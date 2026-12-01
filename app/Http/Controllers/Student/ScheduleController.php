<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use App\Models\Student;
use App\Models\SchoolYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ScheduleController extends Controller
{
    /**
     * Display the student's class schedule.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $student = $user->studentProfile
            ?? Student::where('user_id', $user->id)->first();

        // 1. Fetch available school years
        $schoolYears = SchoolYear::orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->get();

        // 2. Determine selected school year (defaults strictly to current active operational year)
        $selectedSchoolYearId = $request->query('school_year_id');
        if ($selectedSchoolYearId) {
            $selectedSchoolYear = $schoolYears->firstWhere('id', $selectedSchoolYearId)
                ?? $schoolYears->firstWhere('is_current', true)
                ?? $schoolYears->first();
        } else {
            $selectedSchoolYear = $schoolYears->firstWhere('is_current', true)
                ?? (($student && $student->school_year_id) ? $schoolYears->firstWhere('id', $student->school_year_id) : $schoolYears->first());
        }

        $selectedSchoolYearId = $selectedSchoolYear?->id;

        // Resolve student's effective grade level in the selected academic year from enrollments
        $targetEnrollment = $student ? $student->enrollments()->where('school_year_id', $selectedSchoolYearId)->first() : null;
        $effectiveGradeLevel = $targetEnrollment?->grade_level ?: $student?->grade_level;

        // 3. Fetch scheduled classes for the student's effective grade level and selected school year
        $schedules = collect();
        if ($student && $effectiveGradeLevel) {
            $schedules = ClassSchedule::with([
                'subjectAssignment.subject',
                'subjectAssignment.teacher',
                'subjectAssignment.schoolYear'
            ])
            ->whereHas('subjectAssignment', function ($q) use ($effectiveGradeLevel, $selectedSchoolYearId) {
                $aliases = class_exists(\App\Http\Controllers\Admin\GradeLevelController::class)
                    ? \App\Http\Controllers\Admin\GradeLevelController::getGradeAliases($effectiveGradeLevel)
                    : [$effectiveGradeLevel];
                $q->whereIn('grade_level', $aliases);
                if ($selectedSchoolYearId) {
                    $q->where('school_year_id', $selectedSchoolYearId);
                }
            })
            ->orderByRaw("CASE day_of_week WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 WHEN 'Sunday' THEN 7 ELSE 8 END")
            ->orderBy('start_time')
            ->get()
            ->unique(fn ($schedule) => implode('|', [
                $schedule->subject_assignment_id,
                $schedule->day_of_week,
                $schedule->start_time,
                $schedule->end_time,
            ]))
            ->values();
        }

        // 4. Return JSON if AJAX request (e.g. for dynamic filter reloading)
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'student' => [
                    'id' => $student?->id,
                    'name' => $student?->full_name,
                    'grade_level' => $effectiveGradeLevel ?: ($student?->grade_level ?? ''),
                    'section' => $student?->section ?? 'Regular',
                    'school_year' => $selectedSchoolYear?->name,
                ],
                'selected_school_year_id' => $selectedSchoolYearId,
                'schedules' => $schedules->map(function ($s) {
                    return [
                        'id' => $s->id,
                        'day_of_week' => $s->day_of_week,
                        'start_time' => $s->start_time,
                        'end_time' => $s->end_time,
                        'formatted_time' => $s->formatted_time,
                        'room' => $s->room ?? 'TBA',
                        'subject_name' => $s->subjectAssignment?->subject?->name ?? 'N/A',
                        'teacher_name' => $s->subjectAssignment?->teacher?->name ?? 'TBA',
                        'grade_level' => $s->subjectAssignment?->grade_level ?? '',
                        'school_year_name' => $s->subjectAssignment?->schoolYear?->name ?? '',
                        'color_theme' => $s->color_theme,
                    ];
                }),
            ]);
        }

        // 5. Define standard timetable slots
        $timeSlots = [
            ['label' => '7:00 – 8:00 AM',  'start' => '07:00:00', 'end' => '08:00:00', 'is_break' => false],
            ['label' => '8:00 – 9:00 AM',  'start' => '08:00:00', 'end' => '09:00:00', 'is_break' => false],
            ['label' => '9:00 – 10:00 AM', 'start' => '09:00:00', 'end' => '10:00:00', 'is_break' => false],
            ['label' => '10:00 – 11:00 AM','start' => '10:00:00', 'end' => '11:00:00', 'is_break' => false],
            ['label' => '11:00 – 12:00 PM','start' => '11:00:00', 'end' => '12:00:00', 'is_break' => false],
            ['label' => '12:00 – 1:00 PM', 'start' => '12:00:00', 'end' => '13:00:00', 'is_break' => true, 'break_title' => 'Lunch Break'],
            ['label' => '1:00 – 2:00 PM',  'start' => '13:00:00', 'end' => '14:00:00', 'is_break' => false],
            ['label' => '2:00 – 3:00 PM',  'start' => '14:00:00', 'end' => '15:00:00', 'is_break' => false],
            ['label' => '3:00 – 4:00 PM',  'start' => '15:00:00', 'end' => '16:00:00', 'is_break' => false],
        ];

        // Merge any custom schedule start times not in standard list
        $existingStarts = collect($timeSlots)->pluck('start')->toArray();
        $customSchedules = $schedules
            ->reject(fn($s) => in_array($s->start_time, $existingStarts))
            ->unique(fn($s) => $s->start_time . '|' . $s->end_time);
        foreach ($customSchedules as $cs) {
            $timeSlots[] = [
                'label' => $cs->formatted_time,
                'start' => $cs->start_time,
                'end' => $cs->end_time,
                'is_break' => false,
            ];
        }
        usort($timeSlots, fn($a, $b) => strcmp($a['start'], $b['start']));

        $daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
        if ($schedules->contains('day_of_week', 'Saturday')) {
            $daysOfWeek[] = 'Saturday';
        }

        // Group schedules by day and time slot
        $schedulesGrid = [];
        foreach ($timeSlots as $slot) {
            $schedulesGrid[$slot['start']] = [];
            foreach ($daysOfWeek as $day) {
                $matched = $schedules->filter(function ($item) use ($day, $slot) {
                    return $item->day_of_week === $day &&
                        date('H:i', strtotime($item->start_time)) === date('H:i', strtotime($slot['start']));
                });
                $schedulesGrid[$slot['start']][$day] = $matched;
            }
        }

        // Also group by day for mobile view
        $schedulesByDay = [];
        foreach ($daysOfWeek as $day) {
            $schedulesByDay[$day] = $schedules->filter(fn($item) => $item->day_of_week === $day);
        }

        return view('student.schedule.index', compact(
            'student',
            'schoolYears',
            'selectedSchoolYear',
            'schedules',
            'timeSlots',
            'daysOfWeek',
            'schedulesGrid',
            'schedulesByDay'
        ));
    }
}
