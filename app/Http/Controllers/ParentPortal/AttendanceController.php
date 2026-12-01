<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ParentRecord;
use App\Services\AttendanceScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    /**
     * Display the child attendance monitoring view for the parent.
     */
    public function index(Request $request)
    {
        $parent = $request->attributes->get('parent') 
            ?? ParentRecord::with('students')->where('user_id', Auth::id())->first();

        $students = $parent ? $parent->students->sortBy('last_name')->values() : collect();

        $selectedStudentId = $request->query('student_id') ?? $students->first()?->id;
        $student = $selectedStudentId ? $students->firstWhere('id', (int) $selectedStudentId) : null;

        if (!$student) {
            return view('parent.attendance.index', [
                'students'           => $students,
                'student'            => null,
                'todayAttendance'    => null,
                'overallStats'       => null,
                'monthStats'         => null,
                'selectedMonth'      => now()->format('Y-m'),
                'monthAttendances'   => collect(),
                'calendarDays'       => [],
                'scheduledDays'      => [],
                'todayClassInfo'     => null,
            ]);
        }

        // Selected Month (defaults to current month: YYYY-MM)
        $selectedMonth = $request->query('month', Carbon::now()->format('Y-m'));
        $monthDate = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();

        // Today's Status
        $todayAttendance = Attendance::with('teacher')
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', Carbon::today())
            ->first();

        // Evaluate today's schedule and calendar status
        $todayClassInfo = AttendanceScheduleService::evaluateClassDay(Carbon::today(), $student->grade_level, $student->school_year_id);

        // Overall School Year Attendance Stats (Scoped to Active School Year Date Range)
        $activeSy = \App\Models\SchoolYear::where('is_current', true)->first();
        $attendancesQuery = Attendance::where('student_id', $student->id);
        if ($activeSy && $activeSy->start_date && $activeSy->end_date) {
            $attendancesQuery->whereBetween('attendance_date', [
                $activeSy->start_date->toDateString(),
                $activeSy->end_date->toDateString(),
            ]);
        }
        $allAttendances = $attendancesQuery->get();
        $totalDays = $allAttendances->count();
        $presentDays = $allAttendances->where('status', 'present')->count();
        $lateDays = $allAttendances->where('status', 'late')->count();
        $absentDays = $allAttendances->where('status', 'absent')->count();
        $excusedDays = $allAttendances->where('status', 'excused')->count();

        $attendanceRate = $totalDays > 0 
            ? round((($presentDays + $lateDays) / $totalDays) * 100, 1) 
            : 100.0;

        $overallStats = [
            'total'           => $totalDays,
            'present'         => $presentDays,
            'late'            => $lateDays,
            'absent'          => $absentDays,
            'excused'         => $excusedDays,
            'attendance_rate' => $attendanceRate,
        ];

        // Monthly Attendance Logs
        $monthAttendances = Attendance::with('teacher')
            ->where('student_id', $student->id)
            ->whereYear('attendance_date', $monthDate->year)
            ->whereMonth('attendance_date', $monthDate->month)
            ->orderBy('attendance_date', 'desc')
            ->get();

        $monthTotal = $monthAttendances->count();
        $monthPresent = $monthAttendances->where('status', 'present')->count();
        $monthLate = $monthAttendances->where('status', 'late')->count();
        $monthAbsent = $monthAttendances->where('status', 'absent')->count();
        $monthExcused = $monthAttendances->where('status', 'excused')->count();
        $monthRate = $monthTotal > 0 
            ? round((($monthPresent + $monthLate) / $monthTotal) * 100, 1) 
            : 100.0;

        $monthStats = [
            'total'           => $monthTotal,
            'present'         => $monthPresent,
            'late'            => $monthLate,
            'absent'          => $monthAbsent,
            'excused'         => $monthExcused,
            'attendance_rate' => $monthRate,
            'month_label'     => $monthDate->format('F Y'),
        ];

        // Scheduled Days for student's grade level
        $scheduledDays = AttendanceScheduleService::getScheduledDaysForGrade($student->grade_level, $student->school_year_id);

        // Build Month Calendar integrated with ClassSchedule & CalendarEvent
        $calendarDays = AttendanceScheduleService::buildMonthCalendar(
            $monthDate,
            $student->grade_level,
            $student->school_year_id,
            $monthAttendances
        );

        return view('parent.attendance.index', compact(
            'students',
            'student',
            'todayAttendance',
            'overallStats',
            'monthStats',
            'selectedMonth',
            'monthAttendances',
            'calendarDays',
            'scheduledDays',
            'todayClassInfo'
        ));
    }
}
