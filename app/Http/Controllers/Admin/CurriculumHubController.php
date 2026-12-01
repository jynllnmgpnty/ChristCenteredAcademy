<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\ClassSchedule;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CurriculumHubController extends Controller
{
    public const GRADE_LEVELS = [
        'Kindergarten',
        'Grade 1',
        'Grade 2',
        'Grade 3',
        'Grade 4',
        'Grade 5',
        'Grade 6',
    ];

    public const VALID_GRADE_LEVELS = [
        'Kindergarten',
        'Kinder',
        'Grade 1',
        'Grade 2',
        'Grade 3',
        'Grade 4',
        'Grade 5',
        'Grade 6',
    ];

    public const DAYS = [
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
    ];

    /**
     * Display the Unified Curriculum, Teaching Load & Timetable Hub.
     */
    public function index(Request $request)
    {
        $schoolYears = SchoolYear::orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->get();

        $selectedSyId = $request->query('school_year_id');
        $selectedSy = $selectedSyId
            ? ($schoolYears->firstWhere('id', (int) $selectedSyId) ?? $schoolYears->firstWhere('is_current', true) ?? $schoolYears->first())
            : ($schoolYears->firstWhere('is_current', true) ?? $schoolYears->first());

        $selectedSyId = $selectedSy?->id;

        $selectedGrade = $request->query('grade_level', '');
        $activeView = $request->query('view', 'matrix'); // 'matrix' or 'timetable'
        $search = trim((string) $request->query('search', ''));
        $statusFilter = $request->query('status', ''); // '', 'scheduled', 'needs_schedule', 'unassigned'

        $gradeOrderSql = "CASE grade_level
            WHEN 'Kindergarten' THEN 1
            WHEN 'Kinder' THEN 2
            WHEN 'Grade 1' THEN 3
            WHEN 'Grade 2' THEN 4
            WHEN 'Grade 3' THEN 5
            WHEN 'Grade 4' THEN 6
            WHEN 'Grade 5' THEN 7
            WHEN 'Grade 6' THEN 8
            ELSE 99 END";

        $dayOrderSql = "CASE day_of_week
            WHEN 'Monday' THEN 1
            WHEN 'Tuesday' THEN 2
            WHEN 'Wednesday' THEN 3
            WHEN 'Thursday' THEN 4
            WHEN 'Friday' THEN 5
            WHEN 'Saturday' THEN 6
            ELSE 99 END";

        // Load all subjects
        $subjectsQuery = Subject::query()
            ->orderByRaw($gradeOrderSql)
            ->orderBy('name');

        if ($selectedGrade !== '') {
            if ($selectedGrade === 'Kindergarten') {
                $subjectsQuery->whereIn('grade_level', ['Kindergarten', 'Kinder']);
            } else {
                $subjectsQuery->where('grade_level', $selectedGrade);
            }
        }

        if ($search !== '') {
            $subjectsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $subjects = $subjectsQuery->get();

        // Load all SubjectAssignments for the selected School Year (with teacher & schedules)
        $assignmentsQuery = SubjectAssignment::with([
            'teacher',
            'subject',
            'schoolYear',
            'schedules' => function ($q) use ($dayOrderSql) {
                $q->orderByRaw($dayOrderSql)
                  ->orderBy('start_time');
            },
        ]);

        if ($selectedSyId) {
            $assignmentsQuery->where('school_year_id', $selectedSyId);
        }

        $assignments = $assignmentsQuery->get();

        // Map assignments by [subject_id] (and fallback by subject_id + normalized grade_level)
        $assignmentsBySubject = $assignments->keyBy('subject_id');

        // Build unified rows combining Subject -> Assignment -> Schedules
        $unifiedRows = $subjects->map(function (Subject $subject) use ($assignmentsBySubject) {
            $assignment = $assignmentsBySubject->get($subject->id);
            $schedules = $assignment ? $assignment->schedules : collect();

            if ($schedules->isNotEmpty()) {
                $setupStatus = 'scheduled';
            } elseif ($assignment && $assignment->teacher_id) {
                $setupStatus = 'needs_schedule';
            } else {
                $setupStatus = 'unassigned';
            }

            return (object) [
                'subject'      => $subject,
                'assignment'   => $assignment,
                'teacher'      => $assignment?->teacher,
                'schedules'    => $schedules,
                'setup_status' => $setupStatus,
                'grade_level'  => $subject->grade_level === 'Kinder' ? 'Kindergarten' : $subject->grade_level,
            ];
        });

        // Also include any SubjectAssignment whose grade_level differs or wasn't matched above
        if ($statusFilter !== '') {
            $unifiedRows = $unifiedRows->filter(fn ($row) => $row->setup_status === $statusFilter)->values();
        }

        // KPI counts (across all subjects for selected grade / school year before status filter)
        $allSubjectsCount = $subjects->count();
        $assignedLoadsCount = 0;
        $fullyScheduledCount = 0;
        $totalScheduleSlots = 0;

        foreach ($subjects as $subj) {
            $assn = $assignmentsBySubject->get($subj->id);
            if ($assn && ($assn->teacher_id || $assn->schedules->isNotEmpty())) {
                $assignedLoadsCount++;
                $slotCount = $assn->schedules->count();
                $totalScheduleSlots += $slotCount;
                if ($slotCount > 0) {
                    $fullyScheduledCount++;
                }
            }
        }
        $unassignedCount = max(0, $allSubjectsCount - $assignedLoadsCount);
        $needsScheduleCount = max(0, $assignedLoadsCount - $fullyScheduledCount);

        // Per-grade-level badge counts for the grade tabs
        $allSubjectsForTabs = Subject::select('id', 'grade_level')->get();
        $gradeCounts = [];
        foreach (self::GRADE_LEVELS as $g) {
            $gradeCounts[$g] = $allSubjectsForTabs->filter(function ($s) use ($g) {
                $norm = $s->grade_level === 'Kinder' ? 'Kindergarten' : $s->grade_level;
                return $norm === $g;
            })->count();
        }

        // Teachers list for inline dropdowns & modals
        $teachers = User::where('role', 'teacher')
            ->orderBy('name')
            ->get();

        // All subjects list for the Quick Setup modal selector
        $allSubjectsCatalog = Subject::orderByRaw($gradeOrderSql)
            ->orderBy('name')
            ->get();

        // Weekly Timetable Grid data (filtered by selectedGrade and optional teacher_id)
        $selectedTeacherId = $request->query('teacher_id', '');
        $timetableSchedules = ClassSchedule::with([
            'subjectAssignment.subject',
            'subjectAssignment.teacher',
            'subjectAssignment.schoolYear',
        ])
        ->whereHas('subjectAssignment', function ($q) use ($selectedSyId, $selectedGrade, $selectedTeacherId) {
            if ($selectedSyId) {
                $q->where('school_year_id', $selectedSyId);
            }
            if ($selectedGrade !== '') {
                if ($selectedGrade === 'Kindergarten') {
                    $q->whereIn('grade_level', ['Kindergarten', 'Kinder']);
                } else {
                    $q->where('grade_level', $selectedGrade);
                }
            }
            if ($selectedTeacherId !== '') {
                $q->where('teacher_id', (int) $selectedTeacherId);
            }
        })
        ->orderByRaw($dayOrderSql)
        ->orderBy('start_time')
        ->get();

        $classrooms = Classroom::active()->orderBy('is_shared')->orderBy('room_number')->get();

        return view('admin.curriculum.index', [
            'schoolYears'          => $schoolYears,
            'selectedSy'           => $selectedSy,
            'selectedSyId'         => $selectedSyId,
            'gradeLevels'          => self::GRADE_LEVELS,
            'selectedGrade'        => $selectedGrade,
            'activeView'           => $activeView,
            'search'               => $search,
            'statusFilter'         => $statusFilter,
            'selectedTeacherId'    => $selectedTeacherId,
            'daysOfWeek'           => self::DAYS,
            'unifiedRows'          => $unifiedRows,
            'teachers'             => $teachers,
            'allSubjectsCatalog'   => $allSubjectsCatalog,
            'classrooms'           => $classrooms,
            'timetableSchedules'   => $timetableSchedules,
            'gradeCounts'          => $gradeCounts,
            'totalCatalogCount'    => $allSubjectsForTabs->count(),
            'kpis' => [
                'total_subjects'   => $allSubjectsCount,
                'assigned_loads'   => $assignedLoadsCount,
                'unassigned'       => $unassignedCount,
                'needs_schedule'   => $needsScheduleCount,
                'fully_scheduled'  => $fullyScheduledCount,
                'total_slots'      => $totalScheduleSlots,
            ],
        ]);
    }

    /**
     * All-in-One Quick Setup: Create or select Subject (single or multi-grade) + Assign Teacher + Add Schedule Slots.
     */
    public function quickSetup(Request $request)
    {
        $mode = $request->input('subject_mode', 'new'); // 'new' or 'existing'

        // Support both single `grade_level` and multi-select `grade_levels[]`
        if ($mode !== 'existing') {
            if ($request->has('grade_level') && !$request->has('grade_levels')) {
                $gl = $request->input('grade_level');
                $request->merge(['grade_levels' => is_array($gl) ? $gl : ($gl ? [$gl] : [])]);
            }
        }

        $rules = [
            'school_year_id' => 'required|exists:school_years,id',
            'teacher_id'     => 'nullable|exists:users,id',
            'days_of_week'   => 'nullable|array',
            'days_of_week.*' => 'string|in:' . implode(',', self::DAYS),
            'start_time'     => 'nullable|date_format:H:i',
            'end_time'       => 'nullable|date_format:H:i|after:start_time',
            'room'           => 'nullable|string|max:100',
        ];

        if ($mode === 'existing') {
            $rules['subject_id'] = 'required|exists:subjects,id';
        } else {
            $rules['code']           = 'nullable|string|max:50';
            $rules['name']           = 'required|string|max:255';
            $rules['grade_levels']   = 'required|array|min:1';
            $rules['grade_levels.*'] = 'required|string|in:' . implode(',', self::VALID_GRADE_LEVELS);
            $rules['is_subject']     = 'nullable|boolean';
            $rules['description']    = 'nullable|string|max:500';
        }

        $validated = $request->validate($rules, [
            'grade_levels.required' => 'Please select at least one grade level.',
            'grade_levels.min'      => 'Please select at least one grade level.',
        ]);

        $hasScheduleInput = !empty($validated['days_of_week']) && !empty($validated['start_time']) && !empty($validated['end_time']);

        DB::beginTransaction();
        try {
            $targetSubjects = [];

            // Step 1: Resolve or Create Subject(s) for each selected grade level
            if ($mode === 'existing') {
                $targetSubjects[] = Subject::findOrFail($validated['subject_id']);
            } else {
                $cleanName = trim($validated['name']);
                $isSubject = $request->has('is_subject')
                    ? $request->boolean('is_subject')
                    : !in_array(strtolower($cleanName), ['arrival', 'arrival time', 'assembly', 'morning assembly', 'flag ceremony', 'recess', 'lunch', 'break', 'dismissal', 'homeroom routine', 'routine', 'dispersal']);

                foreach ($validated['grade_levels'] as $idx => $targetGrade) {
                    $targetGradeNorm = in_array($targetGrade, ['Kinder', 'Kindergarten'])
                        ? ['Kindergarten', 'Kinder']
                        : [$targetGrade];

                    $existingSubj = Subject::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($cleanName)])
                        ->whereIn('grade_level', $targetGradeNorm)
                        ->first();

                    if ($existingSubj) {
                        if ($request->has('is_subject') && (bool)$existingSubj->is_subject !== (bool)$isSubject) {
                            $existingSubj->update(['is_subject' => $isSubject]);
                        }
                        $targetSubjects[] = $existingSubj;
                    } else {
                        $generatedCode = (!empty($validated['code']) && count($validated['grade_levels']) === 1)
                            ? strtoupper(trim($validated['code']))
                            : Subject::generateUniqueCode($cleanName, $targetGrade);

                        $targetSubjects[] = Subject::create([
                            'code'        => $generatedCode,
                            'name'        => $cleanName,
                            'grade_level' => $targetGrade,
                            'is_subject'  => $isSubject,
                            'description' => $validated['description'] ?? null,
                        ]);
                    }
                }
            }

            $firstSubject = $targetSubjects[0];
            $gradeSummary = collect($targetSubjects)->pluck('grade_level')->implode(', ');
            $stepsDone = ["Subject '{$firstSubject->name}' ({$gradeSummary}) saved"];

            $teacher = !empty($validated['teacher_id']) ? User::find($validated['teacher_id']) : null;
            if ($teacher) {
                $stepsDone[] = "assigned to {$teacher->name}";
            } elseif ($hasScheduleInput) {
                $stepsDone[] = "configured without a specific teacher (routine / arrival / break)";
            }

            foreach ($targetSubjects as $subject) {
                // Step 2: Assign Teacher (Teaching Load) or create routine assignment when schedule slots are provided
                $assignment = null;
                if (!empty($validated['teacher_id']) || $hasScheduleInput) {
                    $assignment = SubjectAssignment::firstOrNew([
                        'subject_id'     => $subject->id,
                        'grade_level'    => $subject->grade_level,
                        'school_year_id' => $validated['school_year_id'],
                    ]);

                    if (!empty($validated['teacher_id'])) {
                        $assignment->teacher_id = $validated['teacher_id'];
                    }

                    $assignment->save();
                    $assignment->load(['subject', 'teacher', 'schoolYear']);
                }

                // Step 3: Create Schedule Slots if provided
                if ($hasScheduleInput && $assignment) {
                    $startTime = Carbon::createFromFormat('H:i', $validated['start_time'])->format('H:i:s');
                    $endTime   = Carbon::createFromFormat('H:i', $validated['end_time'])->format('H:i:s');
                    $room      = !empty($validated['room']) ? trim($validated['room']) : 'Room 201';

                    foreach ($validated['days_of_week'] as $day) {
                        $conflictError = $this->detectScheduleConflict(
                            $assignment,
                            $day,
                            $startTime,
                            $endTime,
                            $room
                        );

                        if ($conflictError) {
                            DB::rollBack();
                            return back()->withInput()->withErrors(['schedule_conflict' => $conflictError]);
                        }
                    }

                    foreach ($validated['days_of_week'] as $day) {
                        ClassSchedule::updateOrCreate(
                            [
                                'subject_assignment_id' => $assignment->id,
                                'day_of_week'           => $day,
                                'start_time'            => $startTime,
                                'end_time'              => $endTime,
                            ],
                            [
                                'room' => $room,
                            ]
                        );
                    }
                }
            }

            if ($hasScheduleInput) {
                $daysStr = implode(', ', $validated['days_of_week']);
                $stepsDone[] = "scheduled on {$daysStr} ({$validated['start_time']} - {$validated['end_time']})";
            }

            DB::commit();

            if (class_exists(AuditLogger::class)) {
                AuditLogger::log(
                    'curriculum_quick_setup',
                    implode(', ', $stepsDone)
                );
            }

            $redirectGrade = count($targetSubjects) === 1
                ? ($firstSubject->grade_level === 'Kinder' ? 'Kindergarten' : $firstSubject->grade_level)
                : '';

            return redirect()->route('admin.curriculum.index', [
                'school_year_id' => $validated['school_year_id'],
                'grade_level'    => $redirectGrade,
            ])->with('success', ucfirst(implode(' • ', $stepsDone)) . '.');
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Inline Teacher Assignment (creates/updates or removes SubjectAssignment for a Subject in a School Year).
     */
    public function assignTeacher(Request $request)
    {
        $validated = $request->validate([
            'subject_id'     => 'required|exists:subjects,id',
            'school_year_id' => 'required|exists:school_years,id',
            'teacher_id'     => 'nullable|exists:users,id',
        ]);

        $subject = Subject::findOrFail($validated['subject_id']);

        if (!empty($validated['teacher_id']) && !$subject->isAcademicSubject()) {
            return back()->with('error', "Cannot assign a teaching load to '{$subject->name}'. Non-academic periods and routines cannot have assigned teaching loads.");
        }

        if (empty($validated['teacher_id'])) {
            // Unassign teacher if no teacher selected (preserve existing schedule slots if any)
            $existing = SubjectAssignment::where('subject_id', $subject->id)
                ->where('school_year_id', $validated['school_year_id'])
                ->first();

            if ($existing) {
                if ($existing->schedules()->exists()) {
                    $existing->update(['teacher_id' => null]);
                } else {
                    $existing->delete();
                }
            }

            return back()->with('success', "Set {$subject->name} to No Specific Teacher (Routine / Activity).");
        }

        $teacher = User::findOrFail($validated['teacher_id']);

        // Find existing assignment for this subject + school year
        $assignment = SubjectAssignment::where('subject_id', $subject->id)
            ->where('school_year_id', $validated['school_year_id'])
            ->first();

        if ($assignment) {
            $assignment->update([
                'teacher_id'  => $teacher->id,
                'grade_level' => $subject->grade_level,
            ]);
        } else {
            $assignment = SubjectAssignment::create([
                'subject_id'     => $subject->id,
                'teacher_id'     => $teacher->id,
                'grade_level'    => $subject->grade_level,
                'school_year_id' => $validated['school_year_id'],
            ]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'       => true,
                'message'       => "{$subject->name} assigned to {$teacher->name}.",
                'assignment_id' => $assignment->id,
                'teacher_name'  => $teacher->name,
            ]);
        }

        return back()->with('success', "{$subject->name} assigned to {$teacher->name}.");
    }

    /**
     * Add Schedule Slots directly from the Curriculum Hub inline modal.
     */
    public function storeScheduleSlot(Request $request)
    {
        $validated = $request->validate([
            'subject_id'     => 'required|exists:subjects,id',
            'school_year_id' => 'required|exists:school_years,id',
            'teacher_id'     => 'nullable|exists:users,id',
            'days_of_week'   => 'required|array|min:1',
            'days_of_week.*' => 'required|string|in:' . implode(',', self::DAYS),
            'start_time'     => 'required|date_format:H:i',
            'end_time'       => 'required|date_format:H:i|after:start_time',
            'room'           => 'nullable|string|max:100',
        ]);

        $subject = Subject::findOrFail($validated['subject_id']);

        if (!empty($validated['teacher_id']) && !$subject->isAcademicSubject()) {
            return back()->with('error', "Cannot assign a teaching load to '{$subject->name}'. Non-academic periods and routines cannot have assigned teaching loads.");
        }

        $assignment = SubjectAssignment::where('subject_id', $subject->id)
            ->where('school_year_id', $validated['school_year_id'])
            ->first();

        $teacherId = !empty($validated['teacher_id']) ? (int) $validated['teacher_id'] : null;

        if (!$assignment) {
            $assignment = SubjectAssignment::create([
                'subject_id'     => $subject->id,
                'teacher_id'     => $teacherId,
                'grade_level'    => $subject->grade_level,
                'school_year_id' => $validated['school_year_id'],
            ]);
        } elseif (!empty($teacherId) && $assignment->teacher_id !== $teacherId) {
            $assignment->update(['teacher_id' => $teacherId]);
        }

        $assignment->load(['subject', 'teacher', 'schoolYear']);

        $startTime = Carbon::createFromFormat('H:i', $validated['start_time'])->format('H:i:s');
        $endTime   = Carbon::createFromFormat('H:i', $validated['end_time'])->format('H:i:s');
        $room      = !empty($validated['room']) ? trim($validated['room']) : 'Room 201';

        foreach ($validated['days_of_week'] as $day) {
            $conflictError = $this->detectScheduleConflict($assignment, $day, $startTime, $endTime, $room);
            if ($conflictError) {
                return back()->withInput()->withErrors(['schedule_conflict' => $conflictError]);
            }
        }

        foreach ($validated['days_of_week'] as $day) {
            ClassSchedule::create([
                'subject_assignment_id' => $assignment->id,
                'day_of_week'           => $day,
                'start_time'            => $startTime,
                'end_time'              => $endTime,
                'room'                  => $room,
            ]);
        }

        $daysStr = implode(', ', $validated['days_of_week']);
        return back()->with('success', "Added schedule for {$subject->name} on {$daysStr} ({$validated['start_time']} – {$validated['end_time']}).");
    }

    /**
     * Clone Teaching Loads (and optionally Class Schedules) from a previous School Year to a target School Year.
     */
    public function copyFromSchoolYear(Request $request)
    {
        $validated = $request->validate([
            'source_school_year_id' => 'required|exists:school_years,id',
            'target_school_year_id' => 'required|exists:school_years,id|different:source_school_year_id',
            'include_schedules'     => 'nullable|boolean',
            'grade_level'           => 'nullable|string',
        ]);

        $sourceAssignmentsQuery = SubjectAssignment::with('schedules')
            ->where('school_year_id', $validated['source_school_year_id']);

        if (!empty($validated['grade_level'])) {
            if ($validated['grade_level'] === 'Kindergarten') {
                $sourceAssignmentsQuery->whereIn('grade_level', ['Kindergarten', 'Kinder']);
            } else {
                $sourceAssignmentsQuery->where('grade_level', $validated['grade_level']);
            }
        }

        $sourceAssignments = $sourceAssignmentsQuery->get();

        if ($sourceAssignments->isEmpty()) {
            return back()->with('error', 'No teaching loads found in the selected source school year to copy.');
        }

        $copiedLoads = 0;
        $copiedSchedules = 0;
        $includeSchedules = $request->boolean('include_schedules', true);

        DB::beginTransaction();
        try {
            foreach ($sourceAssignments as $src) {
                if (!$src->subject_id || !$src->teacher_id) {
                    continue;
                }

                $targetAssignment = SubjectAssignment::firstOrCreate(
                    [
                        'subject_id'     => $src->subject_id,
                        'grade_level'    => $src->grade_level,
                        'school_year_id' => $validated['target_school_year_id'],
                    ],
                    [
                        'teacher_id' => $src->teacher_id,
                    ]
                );

                if ($targetAssignment->wasRecentlyCreated) {
                    $copiedLoads++;
                }

                if ($includeSchedules && $src->schedules->isNotEmpty()) {
                    foreach ($src->schedules as $slot) {
                        $exists = ClassSchedule::where('subject_assignment_id', $targetAssignment->id)
                            ->where('day_of_week', $slot->day_of_week)
                            ->where('start_time', $slot->start_time)
                            ->where('end_time', $slot->end_time)
                            ->exists();

                        if (!$exists) {
                            ClassSchedule::create([
                                'subject_assignment_id' => $targetAssignment->id,
                                'day_of_week'           => $slot->day_of_week,
                                'start_time'            => $slot->start_time,
                                'end_time'              => $slot->end_time,
                                'room'                  => $slot->room,
                            ]);
                            $copiedSchedules++;
                        }
                    }
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $sourceSy = SchoolYear::find($validated['source_school_year_id']);
        $targetSy = SchoolYear::find($validated['target_school_year_id']);

        return redirect()->route('admin.curriculum.index', [
            'school_year_id' => $validated['target_school_year_id'],
            'grade_level'    => $validated['grade_level'] ?? '',
        ])->with('success', "Copied {$copiedLoads} teaching load(s) and {$copiedSchedules} schedule slot(s) from {$sourceSy?->name} to {$targetSy?->name}.");
    }

    /**
     * Validate 3-way schedule conflicts (Room, Teacher, Duplicate Assignment Slot).
     */
    private function detectScheduleConflict(
        SubjectAssignment $assignment,
        string $day,
        string $startTime,
        string $endTime,
        ?string $room,
        ?int $ignoreScheduleId = null
    ): ?string {
        $displayStart = Carbon::parse($startTime)->format('g:i A');
        $displayEnd   = Carbon::parse($endTime)->format('g:i A');

        // 1. Room conflict (skip if room is empty or marked as a Shared / For Everyone venue)
        if (!empty($room) && !ClassSchedule::isSharedVenue($room)) {
            $overlappingRoomSlots = ClassSchedule::with(['subjectAssignment.subject', 'subjectAssignment.teacher'])
                ->where('day_of_week', $day)
                ->where('room', $room)
                ->when($ignoreScheduleId, fn ($q) => $q->where('id', '!=', $ignoreScheduleId))
                ->whereHas('subjectAssignment', fn ($q) => $q->where('school_year_id', $assignment->school_year_id))
                ->where(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                      ->where('end_time', '>', $startTime);
                })
                ->get();

            $roomConflict = $overlappingRoomSlots->contains(function (ClassSchedule $slot) use ($assignment, $room) {
                return !ClassSchedule::isCombinedMultiGradeSession($assignment, $room, $slot);
            });

            if ($roomConflict) {
                return "Room '{$room}' is already booked on {$day} between {$displayStart} and {$displayEnd}.";
            }
        }

        // 2. Teacher conflict (only when a specific teacher is assigned; allow combined multi-grade sessions for the same subject)
        if (!empty($assignment->teacher_id)) {
            $overlappingTeacherSlots = ClassSchedule::with(['subjectAssignment.subject', 'subjectAssignment.teacher'])
                ->where('day_of_week', $day)
                ->when($ignoreScheduleId, fn ($q) => $q->where('id', '!=', $ignoreScheduleId))
                ->whereHas('subjectAssignment', function ($q) use ($assignment) {
                    $q->where('teacher_id', $assignment->teacher_id)
                      ->where('school_year_id', $assignment->school_year_id);
                })
                ->where(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                      ->where('end_time', '>', $startTime);
                })
                ->get();

            $teacherConflict = $overlappingTeacherSlots->contains(function (ClassSchedule $slot) use ($assignment, $room) {
                return !ClassSchedule::isCombinedMultiGradeSession($assignment, $room, $slot);
            });

            if ($teacherConflict) {
                $teacherName = $assignment->teacher?->name ?? 'This teacher';
                return "{$teacherName} already has another scheduled class on {$day} during {$displayStart} – {$displayEnd}.";
            }
        }

        // 3. Duplicate assignment slot on same day
        $duplicateSlot = ClassSchedule::where('day_of_week', $day)
            ->where('subject_assignment_id', $assignment->id)
            ->when($ignoreScheduleId, fn ($q) => $q->where('id', '!=', $ignoreScheduleId))
            ->where(function ($q) use ($startTime, $endTime) {
                $q->where('start_time', '<', $endTime)
                  ->where('end_time', '>', $startTime);
            })
            ->exists();

        if ($duplicateSlot) {
            $subjectName = $assignment->subject?->name ?? 'this subject';
            return "A schedule for {$subjectName} already exists on {$day} during {$displayStart} – {$displayEnd}.";
        }

        return null;
    }
}
