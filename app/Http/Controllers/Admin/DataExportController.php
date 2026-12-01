<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassSchedule;
use App\Models\Grade;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentAcademicHistory;
use App\Models\SubjectAssignment;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class DataExportController extends Controller
{
    /**
     * Display the System Oversight Data Export Center.
     */
    public function index(Request $request)
    {
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        $currentSy = SchoolYear::where('is_current', true)->first() ?: $schoolYears->first();

        $selectedSyId = $request->query('school_year_id');
        if ($selectedSyId === 'all') {
            $selectedSy = null;
        } elseif ($selectedSyId) {
            $selectedSy = $schoolYears->firstWhere('id', (int) $selectedSyId) ?: $currentSy;
        } else {
            $selectedSy = $currentSy;
        }

        // Metrics for the selected school year
        $metrics = $this->calculateMetrics($selectedSy);

        return view('admin.data_export.index', [
            'schoolYears'   => $schoolYears,
            'currentSy'     => $currentSy,
            'selectedSy'    => $selectedSy,
            'selectedSyId'  => $selectedSy ? $selectedSy->id : 'all',
            'metrics'       => $metrics,
        ]);
    }

    /**
     * Export Students and Enrollment Census to CSV.
     */
    public function exportStudents(Request $request): StreamedResponse
    {
        $sy = $this->resolveSchoolYear($request);
        $grade = $request->query('grade_level');

        $syLabel = $sy ? str_replace(' ', '_', $sy->name) : 'All_Years';
        $fileName = "CCA_Students_Census_{$syLabel}_" . date('Y-m-d') . ".csv";

        $studentsQuery = Student::with(['schoolYear', 'academicHistories', 'user']);

        if ($sy) {
            $studentsQuery->where(function ($q) use ($sy) {
                $q->where('school_year_id', $sy->id)
                  ->orWhereHas('academicHistories', fn ($sq) => $sq->where('school_year_id', $sy->id));
            });
        }

        if ($grade && $grade !== 'all') {
            $studentsQuery->where('grade_level', $grade);
        }

        $students = $studentsQuery->orderBy('grade_level')->orderBy('last_name')->get();

        $columns = [
            'Student Number', 'LRN', 'Last Name', 'First Name', 'Middle Name',
            'Gender', 'Grade Level', 'Enrollment Status', 'Payment Scheme',
            'School Year', 'General Average', 'Promotion Status', 'Guardian Name', 'Guardian Contact', 'Date Enrolled'
        ];

        AuditLogger::log('DATA_EXPORT_STUDENTS', "Exported {$students->count()} student records for " . ($sy ? "S.Y. {$sy->name}" : 'All S.Y.'));

        return $this->streamCsv($fileName, $columns, function ($file) use ($students, $sy) {
            foreach ($students as $student) {
                $history = $sy ? $student->academicHistories->firstWhere('school_year_id', $sy->id) : null;
                $genAvg = $history?->general_average ?: 'N/A';
                $promoStatus = $history?->promotion_status ?: ucfirst($student->enrollment_status);

                fputcsv($file, [
                    $this->sanitizeCsv($student->student_number),
                    $this->sanitizeCsv($student->lrn),
                    $this->sanitizeCsv($student->last_name),
                    $this->sanitizeCsv($student->first_name),
                    $this->sanitizeCsv($student->middle_name),
                    $this->sanitizeCsv($student->gender),
                    $this->sanitizeCsv($history?->grade_level ?: $student->grade_level),
                    $this->sanitizeCsv(ucfirst($student->enrollment_status)),
                    $this->sanitizeCsv(ucfirst(str_replace('_', ' ', $student->payment_scheme))),
                    $this->sanitizeCsv($sy ? $sy->name : ($student->schoolYear?->name ?? 'N/A')),
                    $this->sanitizeCsv($genAvg),
                    $this->sanitizeCsv(ucfirst($promoStatus)),
                    $this->sanitizeCsv($student->guardian_name),
                    $this->sanitizeCsv($student->guardian_phone),
                    $this->sanitizeCsv($student->date_enrolled ? $student->date_enrolled->format('Y-m-d') : 'N/A'),
                ]);
            }
        });
    }

    /**
     * Export Quarterly Academic Grades to CSV.
     */
    public function exportGrades(Request $request): StreamedResponse
    {
        $sy = $this->resolveSchoolYear($request);
        $grade = $request->query('grade_level');

        $syLabel = $sy ? str_replace(' ', '_', $sy->name) : 'All_Years';
        $fileName = "CCA_Academic_Grades_{$syLabel}_" . date('Y-m-d') . ".csv";

        $gradesQuery = Grade::with(['student', 'subject', 'schoolYear', 'encoder']);

        if ($sy) {
            $gradesQuery->where('school_year_id', $sy->id);
        }

        if ($grade && $grade !== 'all') {
            $gradesQuery->whereHas('student', fn ($q) => $q->where('grade_level', $grade));
        }

        $grades = $gradesQuery->orderBy('school_year_id', 'desc')->get();

        $columns = [
            'School Year', 'Student Number', 'Student Name', 'Grade Level',
            'Subject Code', 'Subject Name', 'Grading Term', 'Grade Rating', 'Remarks', 'Encoded By', 'Encoded Date'
        ];

        AuditLogger::log('DATA_EXPORT_GRADES', "Exported {$grades->count()} grade entries for " . ($sy ? "S.Y. {$sy->name}" : 'All S.Y.'));

        return $this->streamCsv($fileName, $columns, function ($file) use ($grades) {
            foreach ($grades as $g) {
                fputcsv($file, [
                    $this->sanitizeCsv($g->schoolYear?->name ?? 'N/A'),
                    $this->sanitizeCsv($g->student?->student_number ?? 'N/A'),
                    $this->sanitizeCsv($g->student?->full_name ?? 'N/A'),
                    $this->sanitizeCsv($g->student?->grade_level ?? 'N/A'),
                    $this->sanitizeCsv($g->subject?->code ?? 'N/A'),
                    $this->sanitizeCsv($g->subject?->name ?? 'N/A'),
                    $this->sanitizeCsv($g->quarter ? ('Term ' . $g->quarter) : 'N/A'),
                    $this->sanitizeCsv($g->grade_value),
                    $this->sanitizeCsv($g->remarks ?: 'N/A'),
                    $this->sanitizeCsv($g->encoder?->name ?? 'Faculty'),
                    $this->sanitizeCsv($g->encoded_at ? $g->encoded_at->format('Y-m-d H:i') : ($g->created_at ? $g->created_at->format('Y-m-d') : 'N/A')),
                ]);
            }
        });
    }

    /**
     * Export Payments & Tuition Collections to CSV.
     */
    public function exportPayments(Request $request): StreamedResponse
    {
        $sy = $this->resolveSchoolYear($request);
        $syLabel = $sy ? str_replace(' ', '_', $sy->name) : 'All_Years';
        $fileName = "CCA_Payments_Ledger_{$syLabel}_" . date('Y-m-d') . ".csv";

        $paymentsQuery = Payment::with(['student', 'studentFee.feeStructure', 'studentFee.schoolYear']);

        if ($sy) {
            $paymentsQuery->where(function ($q) use ($sy) {
                $q->whereHas('studentFee', fn ($sub) => $sub->where('school_year_id', $sy->id))
                  ->orWhereHas('student', fn ($sub) => $sub->where('school_year_id', $sy->id));
            });
        }

        $payments = $paymentsQuery->latest('payment_date')->get();

        $columns = [
            'Payment Date', 'OR Number', 'School Year', 'Student Number', 'Student Name',
            'Grade Level', 'Fee Item', 'Amount (PHP)', 'Payment Method', 'Remarks'
        ];

        AuditLogger::log('DATA_EXPORT_PAYMENTS', "Exported {$payments->count()} payment records for " . ($sy ? "S.Y. {$sy->name}" : 'All S.Y.'));

        return $this->streamCsv($fileName, $columns, function ($file) use ($payments) {
            foreach ($payments as $p) {
                fputcsv($file, [
                    $this->sanitizeCsv($p->payment_date ? $p->payment_date->format('Y-m-d') : 'N/A'),
                    $this->sanitizeCsv($p->or_number ?: 'N/A'),
                    $this->sanitizeCsv($p->studentFee?->schoolYear?->name ?? 'N/A'),
                    $this->sanitizeCsv($p->student?->student_number ?? 'N/A'),
                    $this->sanitizeCsv($p->student?->full_name ?? 'N/A'),
                    $this->sanitizeCsv($p->student?->grade_level ?? 'N/A'),
                    $this->sanitizeCsv($p->studentFee?->feeStructure?->name ?? 'Tuition Fee'),
                    $this->sanitizeCsv(number_format((float) $p->amount, 2, '.', '')),
                    $this->sanitizeCsv(strtoupper(str_replace('_', ' ', $p->payment_method))),
                    $this->sanitizeCsv($p->remarks ?: 'Official Collection'),
                ]);
            }
        });
    }

    /**
     * Export Class Timetables & Schedules to CSV.
     */
    public function exportSchedules(Request $request): StreamedResponse
    {
        $sy = $this->resolveSchoolYear($request);
        $syLabel = $sy ? str_replace(' ', '_', $sy->name) : 'All_Years';
        $fileName = "CCA_Class_Schedules_{$syLabel}_" . date('Y-m-d') . ".csv";

        $schedulesQuery = ClassSchedule::with(['subjectAssignment.subject', 'subjectAssignment.teacher', 'subjectAssignment.schoolYear']);

        if ($sy) {
            $schedulesQuery->whereHas('subjectAssignment', fn ($q) => $q->where('school_year_id', $sy->id));
        }

        $schedules = $schedulesQuery->get();

        $columns = [
            'School Year', 'Grade Level', 'Subject Code', 'Subject Name',
            'Assigned Teacher', 'Day of Week', 'Start Time', 'End Time', 'Room / Section'
        ];

        AuditLogger::log('DATA_EXPORT_SCHEDULES', "Exported {$schedules->count()} schedule slots for " . ($sy ? "S.Y. {$sy->name}" : 'All S.Y.'));

        return $this->streamCsv($fileName, $columns, function ($file) use ($schedules) {
            foreach ($schedules as $s) {
                $assignment = $s->subjectAssignment;
                fputcsv($file, [
                    $this->sanitizeCsv($assignment?->schoolYear?->name ?? 'N/A'),
                    $this->sanitizeCsv($assignment?->grade_level ?? 'N/A'),
                    $this->sanitizeCsv($assignment?->subject?->code ?? 'N/A'),
                    $this->sanitizeCsv($assignment?->subject?->name ?? 'N/A'),
                    $this->sanitizeCsv($assignment?->teacher?->name ?? 'Unassigned'),
                    $this->sanitizeCsv($s->day_of_week),
                    $this->sanitizeCsv($s->formatted_start_time ?: $s->start_time),
                    $this->sanitizeCsv($s->formatted_end_time ?: $s->end_time),
                    $this->sanitizeCsv($s->room ?: 'Regular Room'),
                ]);
            }
        });
    }

    /**
     * Export Attendance Log Summary to CSV.
     */
    public function exportAttendance(Request $request): StreamedResponse
    {
        $sy = $this->resolveSchoolYear($request);
        $syLabel = $sy ? str_replace(' ', '_', $sy->name) : 'All_Years';
        $fileName = "CCA_Attendance_Log_{$syLabel}_" . date('Y-m-d') . ".csv";

        $attendanceQuery = Attendance::with(['student', 'teacher']);

        if ($sy && $sy->start_date && $sy->end_date) {
            $attendanceQuery->whereBetween('attendance_date', [$sy->start_date->format('Y-m-d'), $sy->end_date->format('Y-m-d')]);
        }

        $attendances = $attendanceQuery->orderByDesc('attendance_date')->get();

        $columns = [
            'Attendance Date', 'Student Number', 'Student Name', 'Grade Level',
            'Attendance Status', 'Recorded By Faculty', 'Remarks'
        ];

        AuditLogger::log('DATA_EXPORT_ATTENDANCE', "Exported {$attendances->count()} attendance records for " . ($sy ? "S.Y. {$sy->name}" : 'All S.Y.'));

        return $this->streamCsv($fileName, $columns, function ($file) use ($attendances) {
            foreach ($attendances as $a) {
                fputcsv($file, [
                    $this->sanitizeCsv($a->attendance_date ? (is_string($a->attendance_date) ? $a->attendance_date : $a->attendance_date->format('Y-m-d')) : 'N/A'),
                    $this->sanitizeCsv($a->student?->student_number ?? 'N/A'),
                    $this->sanitizeCsv($a->student?->full_name ?? 'N/A'),
                    $this->sanitizeCsv($a->student?->grade_level ?? 'N/A'),
                    $this->sanitizeCsv(strtoupper($a->status)),
                    $this->sanitizeCsv($a->teacher?->name ?? 'Faculty Adviser'),
                    $this->sanitizeCsv($a->remarks ?: 'Official Record'),
                ]);
            }
        });
    }

    /**
     * Render publication-grade printable / PDF report view.
     */
    public function printReport(Request $request, string $type)
    {
        $sy = $this->resolveSchoolYear($request);
        $grade = $request->query('grade_level');
        $autoPrint = $request->boolean('autoprint') || $request->boolean('pdf');
        $syLabel = $sy ? "S.Y. {$sy->name}" : 'All School Years (Lifetime Archive)';

        $reportTitle = 'Official Institutional Report';
        $summaryMetrics = [];
        $records = collect();

        switch ($type) {
            case 'students':
                $reportTitle = 'Official Student Census & Academic Masterlist';
                $query = Student::with(['schoolYear', 'academicHistories', 'user']);
                if ($sy) {
                    $query->where(function ($q) use ($sy) {
                        $q->where('school_year_id', $sy->id)
                          ->orWhereHas('academicHistories', fn ($sq) => $sq->where('school_year_id', $sy->id));
                    });
                }
                if ($grade && $grade !== 'all') {
                    $query->where('grade_level', $grade);
                }
                $records = $query->orderBy('grade_level')->orderBy('last_name')->get();
                $summaryMetrics = [
                    'Total Students' => $records->count(),
                    'Active Enrolled' => $records->where('enrollment_status', 'enrolled')->count(),
                    'Grade Scope' => ($grade && $grade !== 'all') ? $grade : 'All Grade Levels',
                ];
                break;

            case 'grades':
                $reportTitle = 'Quarterly Academic Ratings & Marks Ledger';
                $query = Grade::with(['student', 'subject', 'schoolYear', 'encoder']);
                if ($sy) {
                    $query->where('school_year_id', $sy->id);
                }
                if ($grade && $grade !== 'all') {
                    $query->whereHas('student', fn ($q) => $q->where('grade_level', $grade));
                }
                $records = $query->orderBy('school_year_id', 'desc')->get();
                $avgGrade = $records->avg('grade_value');
                $summaryMetrics = [
                    'Total Grade Entries' => $records->count(),
                    'Passing Marks (≥75)' => $records->where('grade_value', '>=', 75)->count(),
                    'Cohort Average' => $avgGrade ? number_format((float) $avgGrade, 2) . '%' : 'N/A',
                ];
                break;

            case 'payments':
                $reportTitle = 'Tuition & Fees Official Collection Summary';
                $query = Payment::with(['student', 'studentFee.feeStructure', 'studentFee.schoolYear']);
                if ($sy) {
                    $query->where(function ($q) use ($sy) {
                        $q->whereHas('studentFee', fn ($sub) => $sub->where('school_year_id', $sy->id))
                          ->orWhereHas('student', fn ($sub) => $sub->where('school_year_id', $sy->id));
                    });
                }
                $records = $query->latest('payment_date')->get();
                $totalSum = (float) $records->sum('amount');
                $summaryMetrics = [
                    'Total Transactions' => $records->count(),
                    'Total Collections' => '₱' . number_format($totalSum, 2),
                    'Average Payment' => $records->count() > 0 ? '₱' . number_format($totalSum / $records->count(), 2) : '₱0.00',
                ];
                break;

            case 'schedules':
                $reportTitle = 'Class Timetables & Teaching Load Distribution';
                $query = ClassSchedule::with(['subjectAssignment.subject', 'subjectAssignment.teacher', 'subjectAssignment.schoolYear']);
                if ($sy) {
                    $query->whereHas('subjectAssignment', fn ($q) => $q->where('school_year_id', $sy->id));
                }
                $records = $query->get();
                $summaryMetrics = [
                    'Total Schedule Slots' => $records->count(),
                    'Active Subject Loads' => $records->pluck('subject_assignment_id')->unique()->count(),
                ];
                break;

            case 'attendance':
                $reportTitle = 'Official Daily Attendance Log Summary';
                $query = Attendance::with(['student', 'teacher']);
                if ($sy && $sy->start_date && $sy->end_date) {
                    $query->whereBetween('attendance_date', [$sy->start_date->format('Y-m-d'), $sy->end_date->format('Y-m-d')]);
                }
                $records = $query->orderByDesc('attendance_date')->get();
                $summaryMetrics = [
                    'Total Attendance Logs' => $records->count(),
                    'Present Count' => $records->where('status', 'Present')->count(),
                    'Absent Count' => $records->where('status', 'Absent')->count(),
                ];
                break;

            default:
                abort(404, 'Invalid export report type.');
        }

        AuditLogger::log('DATA_EXPORT_PRINT', "Generated printable / PDF report for '{$type}' ({$records->count()} records) for {$syLabel}");

        return view('admin.data_export.print', [
            'reportTitle'    => $reportTitle,
            'reportType'     => $type,
            'syLabel'        => $syLabel,
            'selectedSy'     => $sy,
            'records'        => $records,
            'recordsCount'   => $records->count(),
            'summaryMetrics' => $summaryMetrics,
            'autoPrint'      => $autoPrint,
        ]);
    }

    /**
     * Helper to resolve selected school year from request.
     */
    protected function resolveSchoolYear(Request $request): ?SchoolYear
    {
        $syId = $request->query('school_year_id');
        if ($syId === 'all') {
            return null;
        }

        if ($syId) {
            return SchoolYear::find($syId);
        }

        return SchoolYear::where('is_current', true)->first();
    }

    /**
     * Calculate summary metrics for the given school year.
     */
    protected function calculateMetrics(?SchoolYear $sy): array
    {
        if (!$sy) {
            return [
                'students_count'   => Student::count(),
                'grades_count'     => Grade::count(),
                'payments_count'   => Payment::count(),
                'payments_total'   => Payment::sum('amount'),
                'schedules_count'  => ClassSchedule::count(),
                'attendance_count' => Attendance::count(),
            ];
        }

        $studentsCount = Student::where('school_year_id', $sy->id)
            ->orWhereHas('academicHistories', fn ($q) => $q->where('school_year_id', $sy->id))
            ->orWhereHas('enrollments', fn ($q) => $q->where('school_year_id', $sy->id))
            ->count();

        $gradesCount = Grade::where('school_year_id', $sy->id)->count();

        $paymentsQuery = Payment::where(function ($q) use ($sy) {
            $q->whereHas('studentFee', fn ($sub) => $sub->where('school_year_id', $sy->id))
              ->orWhereHas('student', fn ($sub) => $sub->where('school_year_id', $sy->id));
        });
        $paymentsCount = $paymentsQuery->count();
        $paymentsTotal = (float) $paymentsQuery->sum('amount');

        $schedulesCount = ClassSchedule::whereHas('subjectAssignment', fn ($q) => $q->where('school_year_id', $sy->id))->count();

        $attendanceQuery = Attendance::query();
        if ($sy->start_date && $sy->end_date) {
            $attendanceQuery->whereBetween('attendance_date', [$sy->start_date->format('Y-m-d'), $sy->end_date->format('Y-m-d')]);
        }
        $attendanceCount = $attendanceQuery->count();

        return [
            'students_count'   => $studentsCount,
            'grades_count'     => $gradesCount,
            'payments_count'   => $paymentsCount,
            'payments_total'   => $paymentsTotal,
            'schedules_count'  => $schedulesCount,
            'attendance_count' => $attendanceCount,
        ];
    }

    /**
     * Helper to stream CSV with UTF-8 BOM.
     */
    protected function streamCsv(string $fileName, array $columns, callable $writer): StreamedResponse
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        return response()->stream(function () use ($columns, $writer) {
            $file = fopen('php://output', 'w');
            // Write UTF-8 BOM so Excel displays accents and special characters properly
            fputs($file, "\xEF\xBB\xBF");
            fputcsv($file, $columns);
            $writer($file);
            fclose($file);
        }, 200, $headers);
    }

    /**
     * Sanitize string against spreadsheet formula injection (=, +, -, @).
     */
    protected function sanitizeCsv($value): string
    {
        $string = is_null($value) ? '' : (string) $value;
        if ($string !== '' && in_array($string[0], ['=', '+', '-', '@'], true)) {
            return "'" . $string;
        }
        return $string;
    }
}
