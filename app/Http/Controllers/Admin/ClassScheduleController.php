<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use App\Models\SubjectAssignment;
use App\Models\SchoolYear;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ClassScheduleController extends Controller
{
    private const GRADE_LEVELS = [
        'Kindergarten', 'Kinder', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6',
    ];

    private const DISPLAY_GRADE_LEVELS = [
        'Kindergarten', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6',
    ];

    private const DAYS = [
        'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday',
    ];

    /**
     * Display a listing of all class schedules.
     */
    public function index(Request $request)
    {
        $query = ClassSchedule::with([
            'subjectAssignment.subject',
            'subjectAssignment.teacher',
            'subjectAssignment.schoolYear',
        ]);

        // Filter by Search (subject, teacher, or room)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('room', 'like', "%{$search}%")
                  ->orWhereHas('subjectAssignment.teacher', fn($t) => $t->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('subjectAssignment.subject', fn($s) => $s->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%"));
            });
        }

        // Filter by Grade Level
        if ($request->filled('grade_level')) {
            $query->whereHas('subjectAssignment', fn($q) => $q->where('grade_level', $request->grade_level));
        }

        // Filter by School Year
        if ($request->filled('school_year_id')) {
            $query->whereHas('subjectAssignment', fn($q) => $q->where('school_year_id', $request->school_year_id));
        }

        // Filter by Day of Week
        if ($request->filled('day_of_week')) {
            $query->where('day_of_week', $request->day_of_week);
        }

        $dayOrderSql = "CASE day_of_week
            WHEN 'Monday' THEN 1
            WHEN 'Tuesday' THEN 2
            WHEN 'Wednesday' THEN 3
            WHEN 'Thursday' THEN 4
            WHEN 'Friday' THEN 5
            WHEN 'Saturday' THEN 6
            ELSE 7 END";

        $schedules = $query->orderByRaw($dayOrderSql)
            ->orderBy('start_time')
            ->paginate(15)
            ->withQueryString();

        $gradeLevels = self::DISPLAY_GRADE_LEVELS;
        $daysOfWeek = self::DAYS;
        $schoolYears = SchoolYear::orderByDesc('is_current')->orderByDesc('start_date')->get();

        return view('admin.schedules.index', compact('schedules', 'gradeLevels', 'daysOfWeek', 'schoolYears'));
    }

    /**
     * Show form for creating a new class schedule.
     */
    public function create(Request $request)
    {
        $currentSy = SchoolYear::where('is_current', true)->first();

        $assignments = SubjectAssignment::with(['subject', 'teacher', 'schoolYear'])
            ->when($currentSy, fn($q) => $q->where('school_year_id', $currentSy->id))
            ->orderBy('grade_level')
            ->get();

        $allAssignments = SubjectAssignment::with(['subject', 'teacher', 'schoolYear'])
            ->orderBy('grade_level')
            ->get();

        $gradeLevels = self::DISPLAY_GRADE_LEVELS;
        $daysOfWeek = self::DAYS;
        $schoolYears = SchoolYear::orderByDesc('is_current')->orderByDesc('start_date')->get();
        $selectedAssignmentId = $request->query('subject_assignment_id');
        $selectedGrade = $request->query('grade_level');

        if (!$selectedGrade && $selectedAssignmentId) {
            $targetAssignment = $allAssignments->firstWhere('id', $selectedAssignmentId);
            $selectedGrade = $targetAssignment?->grade_level;
        }

        $classrooms = \App\Models\Classroom::active()->orderBy('is_shared')->orderBy('room_number')->get();

        return view('admin.schedules.create', compact('assignments', 'allAssignments', 'gradeLevels', 'daysOfWeek', 'schoolYears', 'selectedAssignmentId', 'selectedGrade', 'classrooms'));
    }

    /**
     * Store a newly created class schedule.
     */
    public function store(Request $request)
    {
        // Support single day_of_week or days array for backward compatibility
        if ($request->has('day_of_week') && !$request->has('days_of_week')) {
            $dayVal = $request->input('day_of_week');
            $request->merge(['days_of_week' => is_array($dayVal) ? $dayVal : [$dayVal]]);
        } elseif ($request->has('days') && !$request->has('days_of_week')) {
            $request->merge(['days_of_week' => (array) $request->input('days')]);
        }

        $validated = $request->validate([
            'subject_assignment_id' => 'required|exists:subject_assignments,id',
            'days_of_week'          => 'required|array|min:1',
            'days_of_week.*'        => 'required|string|in:' . implode(',', self::DAYS),
            'start_time'            => 'required|date_format:H:i',
            'end_time'              => 'required|date_format:H:i|after:start_time',
            'room'                  => 'nullable|string|max:100',
        ], [
            'days_of_week.required' => 'Please select at least one day of the week.',
            'days_of_week.min'      => 'Please select at least one day of the week.',
            'days_of_week.*.in'     => 'One or more selected days are invalid.',
        ]);

        $assignment = SubjectAssignment::with(['subject', 'teacher', 'schoolYear'])->findOrFail($validated['subject_assignment_id']);

        $startTime = Carbon::createFromFormat('H:i', $validated['start_time'])->format('H:i:s');
        $endTime = Carbon::createFromFormat('H:i', $validated['end_time'])->format('H:i:s');

        // Check conflicts across ALL selected days first
        foreach ($validated['days_of_week'] as $day) {
            // Check for room conflict in the same school year and day (skip if shared venue / For Everyone or combined multi-grade class)
            if (!empty($validated['room']) && !ClassSchedule::isSharedVenue($validated['room'])) {
                $overlappingRoomSlots = ClassSchedule::with(['subjectAssignment.subject', 'subjectAssignment.teacher'])
                    ->where('day_of_week', $day)
                    ->where('room', $validated['room'])
                    ->whereHas('subjectAssignment', fn($q) => $q->where('school_year_id', $assignment->school_year_id))
                    ->where(function ($q) use ($startTime, $endTime) {
                        $q->where('start_time', '<', $endTime)
                          ->where('end_time', '>', $startTime);
                    })
                    ->get();

                $roomConflict = $overlappingRoomSlots->contains(function (ClassSchedule $slot) use ($assignment, $validated) {
                    return !ClassSchedule::isCombinedMultiGradeSession($assignment, $validated['room'], $slot);
                });

                if ($roomConflict) {
                    return back()->withInput()->withErrors([
                        'room' => "Room '{$validated['room']}' is already booked on {$day} between {$validated['start_time']} and {$validated['end_time']}.",
                    ]);
                }
            }

            // Check for teacher schedule conflict (only when a specific teacher is assigned; allow combined multi-grade sessions)
            if (!empty($assignment->teacher_id)) {
                $overlappingTeacherSlots = ClassSchedule::with(['subjectAssignment.subject', 'subjectAssignment.teacher'])
                    ->where('day_of_week', $day)
                    ->whereHas('subjectAssignment', function ($q) use ($assignment) {
                        $q->where('teacher_id', $assignment->teacher_id)
                          ->where('school_year_id', $assignment->school_year_id);
                    })
                    ->where(function ($q) use ($startTime, $endTime) {
                        $q->where('start_time', '<', $endTime)
                          ->where('end_time', '>', $startTime);
                    })
                    ->get();

                $teacherConflict = $overlappingTeacherSlots->contains(function (ClassSchedule $slot) use ($assignment, $validated) {
                    return !ClassSchedule::isCombinedMultiGradeSession($assignment, $validated['room'] ?? null, $slot);
                });

                if ($teacherConflict) {
                    $teacherName = $assignment->teacher?->name ?? 'This teacher';
                    return back()->withInput()->withErrors([
                        'start_time' => "{$teacherName} already has another scheduled class on {$day} during this time ({$validated['start_time']} - {$validated['end_time']}).",
                    ]);
                }
            }

            // Check duplicate schedule for this same subject assignment on this day
            $duplicateSchedule = ClassSchedule::where('day_of_week', $day)
                ->where('subject_assignment_id', $assignment->id)
                ->where(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                      ->where('end_time', '>', $startTime);
                })
                ->exists();

            if ($duplicateSchedule) {
                return back()->withInput()->withErrors([
                    'days_of_week' => "A schedule for {$assignment->subject?->name} already exists on {$day} during this time.",
                ]);
            }
        }

        // Create schedule for each selected day
        foreach ($validated['days_of_week'] as $day) {
            ClassSchedule::create([
                'subject_assignment_id' => $validated['subject_assignment_id'],
                'day_of_week'           => $day,
                'start_time'            => $startTime,
                'end_time'              => $endTime,
                'room'                  => $validated['room'] ?? 'Room 201',
            ]);
        }

        $daysStr = implode(', ', $validated['days_of_week']);
        if (class_exists(\App\Services\AuditLogger::class)) {
            \App\Services\AuditLogger::log(
                'create_class_schedule',
                "Created class schedule for {$assignment->subject?->name} ({$assignment->grade_level}) on {$daysStr} ({$validated['start_time']} - {$validated['end_time']})"
            );
        }

        $dayCount = count($validated['days_of_week']);
        $msg = $dayCount === 1
            ? "Class schedule for {$daysStr} added successfully."
            : "{$dayCount} class schedule slots ({$daysStr}) added successfully.";

        return redirect()->route('admin.schedules.index', ['grade_level' => $assignment->grade_level])
            ->with('success', $msg);
    }

    /**
     * Show form for editing an existing class schedule.
     */
    public function edit(ClassSchedule $schedule)
    {
        $schedule->load(['subjectAssignment.subject', 'subjectAssignment.teacher', 'subjectAssignment.schoolYear']);

        $allAssignments = SubjectAssignment::with(['subject', 'teacher', 'schoolYear'])
            ->orderBy('grade_level')
            ->get();

        $gradeLevels = self::GRADE_LEVELS;
        $daysOfWeek = self::DAYS;
        $schoolYears = SchoolYear::orderByDesc('is_current')->orderByDesc('start_date')->get();
        $classrooms = \App\Models\Classroom::active()->orderBy('is_shared')->orderBy('room_number')->get();

        return view('admin.schedules.edit', compact('schedule', 'allAssignments', 'gradeLevels', 'daysOfWeek', 'schoolYears', 'classrooms'));
    }

    /**
     * Update an existing class schedule.
     */
    public function update(Request $request, ClassSchedule $schedule)
    {
        $validated = $request->validate([
            'subject_assignment_id' => 'required|exists:subject_assignments,id',
            'day_of_week'           => 'required|string|in:' . implode(',', self::DAYS),
            'start_time'            => 'required|date_format:H:i',
            'end_time'              => 'required|date_format:H:i|after:start_time',
            'room'                  => 'nullable|string|max:100',
        ]);

        $assignment = SubjectAssignment::with(['subject', 'teacher', 'schoolYear'])->findOrFail($validated['subject_assignment_id']);

        $startTime = Carbon::createFromFormat('H:i', $validated['start_time'])->format('H:i:s');
        $endTime = Carbon::createFromFormat('H:i', $validated['end_time'])->format('H:i:s');

        // Check for room conflict excluding current schedule (skip if shared venue / For Everyone or combined multi-grade class)
        if (!empty($validated['room']) && !ClassSchedule::isSharedVenue($validated['room'])) {
            $overlappingRoomSlots = ClassSchedule::with(['subjectAssignment.subject', 'subjectAssignment.teacher'])
                ->where('id', '!=', $schedule->id)
                ->where('day_of_week', $validated['day_of_week'])
                ->where('room', $validated['room'])
                ->whereHas('subjectAssignment', fn($q) => $q->where('school_year_id', $assignment->school_year_id))
                ->where(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                      ->where('end_time', '>', $startTime);
                })
                ->get();

            $roomConflict = $overlappingRoomSlots->contains(function (ClassSchedule $slot) use ($assignment, $validated) {
                return !ClassSchedule::isCombinedMultiGradeSession($assignment, $validated['room'], $slot);
            });

            if ($roomConflict) {
                return back()->withInput()->withErrors([
                    'room' => "Room '{$validated['room']}' is already booked on {$validated['day_of_week']} between {$validated['start_time']} and {$validated['end_time']}.",
                ]);
            }
        }

        // Check for teacher schedule conflict excluding current schedule (only when a specific teacher is assigned; allow combined multi-grade sessions)
        if (!empty($assignment->teacher_id)) {
            $overlappingTeacherSlots = ClassSchedule::with(['subjectAssignment.subject', 'subjectAssignment.teacher'])
                ->where('id', '!=', $schedule->id)
                ->where('day_of_week', $validated['day_of_week'])
                ->whereHas('subjectAssignment', function ($q) use ($assignment) {
                    $q->where('teacher_id', $assignment->teacher_id)
                      ->where('school_year_id', $assignment->school_year_id);
                })
                ->where(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                      ->where('end_time', '>', $startTime);
                })
                ->get();

            $teacherConflict = $overlappingTeacherSlots->contains(function (ClassSchedule $slot) use ($assignment, $validated) {
                return !ClassSchedule::isCombinedMultiGradeSession($assignment, $validated['room'] ?? null, $slot);
            });

            if ($teacherConflict) {
                $teacherName = $assignment->teacher?->name ?? 'This teacher';
                return back()->withInput()->withErrors([
                    'start_time' => "{$teacherName} already has another scheduled class on {$validated['day_of_week']} during this time.",
                ]);
            }
        }

        $schedule->update([
            'subject_assignment_id' => $validated['subject_assignment_id'],
            'day_of_week'           => $validated['day_of_week'],
            'start_time'            => $startTime,
            'end_time'              => $endTime,
            'room'                  => $validated['room'] ?? 'Room 201',
        ]);

        if (class_exists(\App\Services\AuditLogger::class)) {
            \App\Services\AuditLogger::log(
                'update_class_schedule',
                "Updated schedule #{$schedule->id} for {$assignment->subject?->name} ({$assignment->grade_level}) on {$validated['day_of_week']}"
            );
        }

        return redirect()->route('admin.schedules.index', ['grade_level' => $assignment->grade_level])
            ->with('success', 'Class schedule updated successfully.');
    }

    /**
     * Delete an existing class schedule.
     */
    public function destroy(ClassSchedule $schedule)
    {
        $desc = "Deleted schedule #{$schedule->id} ({$schedule->subjectAssignment?->subject?->name} on {$schedule->day_of_week})";
        $schedule->delete();

        if (class_exists(\App\Services\AuditLogger::class)) {
            \App\Services\AuditLogger::log('delete_class_schedule', $desc);
        }

        return redirect()->route('admin.schedules.index')
            ->with('success', 'Class schedule deleted successfully.');
    }
}
