<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use App\Models\SchoolYear;
use App\Models\SubjectAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ScheduleController extends Controller
{
    /**
     * Display the authenticated faculty member's teaching schedule.
     */
    public function index(Request $request)
    {
        $teacher = Auth::user();

        // 1. Fetch available school years
        $schoolYears = SchoolYear::orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->get();

        // 2. Determine selected school year
        $selectedSchoolYearId = $request->query('school_year_id');
        if ($selectedSchoolYearId) {
            $selectedSchoolYear = $schoolYears->firstWhere('id', $selectedSchoolYearId)
                ?? $schoolYears->firstWhere('is_current', true)
                ?? $schoolYears->first();
        } else {
            $selectedSchoolYear = $schoolYears->firstWhere('is_current', true) ?? $schoolYears->first();
        }

        $selectedSchoolYearId = $selectedSchoolYear?->id;

        // 3. Fetch all assigned grade levels for this teacher in the selected school year (for filter dropdown)
        $teacherAssignments = SubjectAssignment::with('subject')
            ->where('teacher_id', $teacher->id)
            ->when($selectedSchoolYearId, fn($q) => $q->where('school_year_id', $selectedSchoolYearId))
            ->get();

        $availableGradeLevels = $teacherAssignments->pluck('grade_level')->unique()->filter()->values()->all();

        // 4. Build query for teacher's class schedules
        $schedulesQuery = ClassSchedule::with([
            'subjectAssignment.subject',
            'subjectAssignment.schoolYear',
        ])
        ->whereHas('subjectAssignment', function ($q) use ($teacher, $selectedSchoolYearId) {
            $q->where('teacher_id', $teacher->id);
            if ($selectedSchoolYearId) {
                $q->where('school_year_id', $selectedSchoolYearId);
            }
        });

        // Optional filter by Grade Level
        $selectedGradeLevel = $request->query('grade_level');
        if ($selectedGradeLevel && in_array($selectedGradeLevel, $availableGradeLevels)) {
            $schedulesQuery->whereHas('subjectAssignment', fn($q) => $q->where('grade_level', $selectedGradeLevel));
        } else {
            $selectedGradeLevel = null;
        }

        $schedules = $schedulesQuery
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

        // 5. Calculate summary metrics for the teacher's load
        $totalMinutes = 0;
        foreach ($schedules as $sched) {
            if ($sched->start_time && $sched->end_time) {
                $start = Carbon::parse($sched->start_time);
                $end = Carbon::parse($sched->end_time);
                $totalMinutes += max(0, $end->diffInMinutes($start));
            }
        }
        $totalHours = round($totalMinutes / 60, 1);
        $totalPeriods = $schedules->count();
        $distinctSubjectsCount = $schedules->pluck('subjectAssignment.subject_id')->unique()->count();
        $distinctRooms = $schedules->pluck('room')->filter()->unique()->values()->all();

        // 6. Return JSON response if requested via AJAX
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'teacher' => [
                    'id' => $teacher->id,
                    'name' => $teacher->name,
                    'school_year' => $selectedSchoolYear?->name,
                ],
                'selected_school_year_id' => $selectedSchoolYearId,
                'selected_grade_level' => $selectedGradeLevel,
                'total_hours' => $totalHours,
                'total_periods' => $totalPeriods,
                'schedules' => $schedules->map(function ($s) {
                    return [
                        'id' => $s->id,
                        'day_of_week' => $s->day_of_week,
                        'start_time' => $s->start_time,
                        'end_time' => $s->end_time,
                        'formatted_time' => $s->formatted_time,
                        'room' => $s->room ?? 'TBA',
                        'grade_level' => $s->subjectAssignment?->grade_level ?? '',
                        'subject_code' => $s->subjectAssignment?->subject?->code ?? '',
                        'subject_name' => $s->subjectAssignment?->subject?->name ?? 'N/A',
                        'school_year_name' => $s->subjectAssignment?->schoolYear?->name ?? '',
                        'color_theme' => $s->color_theme,
                    ];
                }),
            ]);
        }

        // 7. Define standard timetable slots
        // 7. Build time slots from the teacher's actual distinct class periods
        //    (unlike students who use a fixed hourly grid, teachers may have
        //    non-standard period lengths like 07:30-08:20 or 08:20-09:10)
        $distinctPeriods = $schedules
            ->unique(fn($s) => $s->start_time . '-' . $s->end_time)
            ->sortBy('start_time')
            ->values();

        $timeSlots = [];
        $hasMorning   = $distinctPeriods->contains(fn($s) => $s->start_time < '12:00:00');
        $hasAfternoon = $distinctPeriods->contains(fn($s) => $s->start_time >= '12:00:00');
        $lunchInserted = false;

        foreach ($distinctPeriods as $period) {
            // Auto-insert a lunch break row when transitioning from AM to PM
            if ($hasMorning && $hasAfternoon && !$lunchInserted && $period->start_time >= '12:00:00') {
                $timeSlots[] = [
                    'label' => '12:00 – 1:00 PM',
                    'start' => '12:00:00',
                    'end'   => '13:00:00',
                    'is_break' => true,
                    'break_title' => 'Lunch Break',
                ];
                $lunchInserted = true;
            }

            $timeSlots[] = [
                'label'    => $period->formatted_time,
                'start'    => $period->start_time,
                'end'      => $period->end_time,
                'is_break' => false,
            ];
        }

        $daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
        if ($schedules->contains('day_of_week', 'Saturday')) {
            $daysOfWeek[] = 'Saturday';
        }

        // Group schedules by slot start time and day of week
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

        // Group schedules by day for mobile card view
        $schedulesByDay = [];
        foreach ($daysOfWeek as $day) {
            $schedulesByDay[$day] = $schedules->filter(fn($item) => $item->day_of_week === $day);
        }

        return view('teacher.schedule.index', compact(
            'teacher',
            'schoolYears',
            'selectedSchoolYear',
            'availableGradeLevels',
            'selectedGradeLevel',
            'schedules',
            'timeSlots',
            'daysOfWeek',
            'schedulesGrid',
            'schedulesByDay',
            'totalHours',
            'totalPeriods',
            'distinctSubjectsCount',
            'distinctRooms'
        ));
    }
}
