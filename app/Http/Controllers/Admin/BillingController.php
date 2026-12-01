<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\Finance\FeeAssessmentManager;
use App\Services\Finance\LedgerReconciliationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public function __construct(
        protected LedgerReconciliationService $ledgerService
    ) {}

    public function index(Request $request)
    {
        $schoolYearId = $request->input('school_year_id') ?: SchoolYear::where('is_current', true)->value('id');

        // 1. Authoritative Institutional Metrics
        $metrics = $this->ledgerService->getDashboardMetrics($schoolYearId);

        $totalAssessed      = $metrics['total_assessed'];
        $totalCollected     = $metrics['total_collected'];
        $outstandingBalance = $metrics['outstanding_balance'];
        $collectionRate     = $metrics['collection_rate'];

        // 2. Recent Valid Posted Payments
        $recentPayments = Payment::with(['student'])
            ->where('status', Payment::STATUS_POSTED)
            ->orderBy('payment_date', 'desc')
            ->orderBy('id', 'desc')
            ->take(8)
            ->get();

        // 3. Highest Outstanding Balances by Student
        $studentsWithBalances = DB::table('student_fees')
            ->join('students', 'student_fees.student_id', '=', 'students.id')
            ->select(
                'students.id',
                'students.first_name',
                'students.last_name',
                'students.student_number',
                DB::raw('SUM(student_fees.balance) as total_balance')
            )
            ->where('student_fees.balance', '>', 0)
            ->when($schoolYearId, fn($q) => $q->where('student_fees.school_year_id', $schoolYearId))
            ->groupBy('students.id', 'students.first_name', 'students.last_name', 'students.student_number')
            ->orderByDesc('total_balance')
            ->take(8)
            ->get();

        foreach ($studentsWithBalances as $student) {
            $student->balance = (float) $student->total_balance;
        }

        $studentsWithBalances = $studentsWithBalances->filter(fn($s) => $s->balance > 0);

        return view('admin.billing.index', compact(
            'totalAssessed',
            'totalCollected',
            'outstandingBalance',
            'collectionRate',
            'recentPayments',
            'studentsWithBalances'
        ));
    }

    /**
     * Directory of Pupil's Accounting Files for searching, viewing, and printing official ledgers.
     */
    public function accountingFiles(Request $request)
    {
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();
        $activeSchoolYear = SchoolYear::where('is_current', true)->first();
        $schoolYearId = (int) ($request->input('school_year_id') ?: ($activeSchoolYear?->id ?: $schoolYears->first()?->id));

        $query = Student::with([
            'studentFees' => fn($q) => $schoolYearId ? $q->where('school_year_id', $schoolYearId) : $q,
            'enrollments' => fn($q) => $schoolYearId ? $q->where('school_year_id', $schoolYearId) : $q,
        ]);

        if ($schoolYearId) {
            $query->where(function ($q) use ($schoolYearId) {
                $q->whereHas('enrollments', function ($eq) use ($schoolYearId) {
                    $eq->where('school_year_id', $schoolYearId)
                       ->where('enrollment_status', '!=', 'archived');
                })->orWhere(function ($sq) use ($schoolYearId) {
                    $sq->where('students.school_year_id', $schoolYearId)
                       ->where('students.enrollment_status', '!=', 'archived')
                       ->whereDoesntHave('enrollments');
                });
            });
        } else {
            $query->where('enrollment_status', '!=', 'archived');
        }

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term) {
                $q->where('first_name', 'like', "%{$term}%")
                  ->orWhere('last_name', 'like', "%{$term}%")
                  ->orWhere('student_number', 'like', "%{$term}%")
                  ->orWhere('lrn', 'like', "%{$term}%");
            });
        }

        if ($request->filled('grade_level')) {
            $aliases = FeeAssessmentManager::getGradeAliases($request->grade_level);
            $query->where(function ($q) use ($aliases, $schoolYearId) {
                $q->whereIn('grade_level', $aliases);
                if ($schoolYearId) {
                    $q->orWhereHas('enrollments', function ($eq) use ($aliases, $schoolYearId) {
                        $eq->where('school_year_id', $schoolYearId)
                           ->whereIn('grade_level', $aliases);
                    });
                }
            });
        }

        $students = $query->orderBy('last_name')->orderBy('first_name')->paginate(25)->withQueryString();
        $gradeLevels = ['Kinder', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'];

        return view('admin.billing.accounting_files', compact(
            'students',
            'schoolYears',
            'schoolYearId',
            'gradeLevels'
        ));
    }

    /**
     * Display the official Pupil's Accounting File for a student (Digital replica & printable form).
     */
    public function showAccountingFile(Request $request, \App\Models\Student $student)
    {
        $schoolYearId = $request->input('school_year_id') ?: ($student->school_year_id ?: SchoolYear::where('is_current', true)->value('id'));
        $accountingFile = $this->ledgerService->getPupilAccountingFile($student, $schoolYearId);
        $schoolYears = SchoolYear::orderByDesc('start_date')->get();

        return view('admin.billing.accounting_file', compact('accountingFile', 'student', 'schoolYears', 'schoolYearId'));
    }
}
