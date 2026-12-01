<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\SubjectAssignment;
use App\Services\AttendanceScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    /**
     * Display the daily attendance roster for the teacher.
     */
    public function index(Request $request)
    {
        $teacherId = Auth::id();
        $activeSy = \App\Models\SchoolYear::where('is_current', true)->first();
        $activeSyId = $activeSy?->id;

        // Retrieve assigned grade levels for the teacher in the active academic year
        $assignedGrades = SubjectAssignment::where('teacher_id', $teacherId)
            ->when($activeSyId, fn($q) => $q->where('school_year_id', $activeSyId))
            ->pluck('grade_level')
            ->unique()
            ->filter()
            ->values();

        // If teacher doesn't have subject assignments in the active year, fallback to available grades in active year enrollments
        if ($assignedGrades->isEmpty() && $activeSyId) {
            $assignedGrades = \App\Models\Enrollment::where('school_year_id', $activeSyId)
                ->whereIn('enrollment_status', ['enrolled', 'pending'])
                ->pluck('grade_level')
                ->unique()
                ->values();
        }

        if ($assignedGrades->isEmpty()) {
            $assignedGrades = collect(['Grade 1']);
        }

        // Selected Date (defaults to today)
        $selectedDate = $request->query('date', Carbon::today()->format('Y-m-d'));

        // Selected Grade (defaults to first assigned grade)
        $selectedGrade = $request->query('grade_level', $assignedGrades->first() ?? 'Grade 1');

        // Retrieve enrolled and pending students strictly for this grade in the active academic year
        $students = Student::enrolledInTerm($activeSyId, $selectedGrade, ['enrolled', 'pending'])
            ->with('user')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        // Retrieve existing attendance records for the selected date
        $existingAttendances = Attendance::whereIn('student_id', $students->pluck('id'))
            ->whereDate('attendance_date', $selectedDate)
            ->get()
            ->keyBy('student_id');

        // Calculate summary counters for the selected day
        $counts = [
            'total'      => $students->count(),
            'present'    => $existingAttendances->where('status', 'present')->count(),
            'late'       => $existingAttendances->where('status', 'late')->count(),
            'absent'     => $existingAttendances->where('status', 'absent')->count(),
            'excused'    => $existingAttendances->where('status', 'excused')->count(),
            'unrecorded' => $students->count() - $existingAttendances->count(),
        ];

        // Evaluate class schedule and school calendar for the selected date & grade
        $scheduledDays = AttendanceScheduleService::getScheduledDaysForGrade($selectedGrade);
        $classDayInfo = AttendanceScheduleService::evaluateClassDay($selectedDate, $selectedGrade);

        return view('teacher.attendance.index', compact(
            'assignedGrades',
            'selectedDate',
            'selectedGrade',
            'students',
            'existingAttendances',
            'counts',
            'scheduledDays',
            'classDayInfo'
        ));
    }

    /**
     * Save/update daily attendance records for the roster.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'attendance_date'           => 'required|date',
            'grade_level'               => 'required|string',
            'attendances'               => 'required|array',
            'attendances.*.student_id'  => 'required|exists:students,id',
            'attendances.*.status'      => 'required|in:present,late,absent,excused',
            'attendances.*.remarks'     => 'nullable|string|max:255',
        ]);

        $teacherId = Auth::id();
        $date = $validated['attendance_date'];

        foreach ($validated['attendances'] as $item) {
            Attendance::updateOrCreate(
                [
                    'student_id'      => $item['student_id'],
                    'attendance_date' => $date,
                ],
                [
                    'teacher_id'      => $teacherId,
                    'status'          => $item['status'],
                    'remarks'         => !empty($item['remarks']) ? trim($item['remarks']) : null,
                ]
            );
        }

        $formattedDate = Carbon::parse($date)->format('F d, Y');

        return redirect()->route('teacher.attendance.index', [
            'date'        => $date,
            'grade_level' => $validated['grade_level'],
        ])->with('success', "Attendance for {$formattedDate} recorded successfully.");
    }
}
