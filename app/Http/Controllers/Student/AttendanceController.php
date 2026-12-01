<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Services\AttendanceScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    /**
     * Display the student's personal attendance monitoring dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $student = $user->studentProfile ?? Student::where('user_id', $user->id)->first();

        if (!$student) {
            return view('student.attendance.index', [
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

        // Today's schedule & calendar evaluation
        $todayClassInfo = AttendanceScheduleService::evaluateClassDay(Carbon::today(), $student->grade_level, $student->school_year_id);

        // Overall Attendance Statistics
        $allAttendances = Attendance::where('student_id', $student->id)->get();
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

        // Scheduled days for student's grade level
        $scheduledDays = AttendanceScheduleService::getScheduledDaysForGrade($student->grade_level, $student->school_year_id);

        // Build Month Calendar integrated with ClassSchedule & CalendarEvent
        $calendarDays = AttendanceScheduleService::buildMonthCalendar(
            $monthDate,
            $student->grade_level,
            $student->school_year_id,
            $monthAttendances
        );

        return view('student.attendance.index', compact(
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
