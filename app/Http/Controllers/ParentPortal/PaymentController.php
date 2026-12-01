<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Services\Finance\LedgerReconciliationService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        protected LedgerReconciliationService $ledgerService
    ) {}

    public function index(Request $request)
    {
        $parent = $request->attributes->get('parent');

        // Anti-IDOR: only the parent's explicitly linked children are accessible
        $students = $parent->students->sortBy('last_name')->values();
        $selectedStudentId = (int) ($request->query('student_id') ?? $students->first()?->id);

        if (!$selectedStudentId) {
            return view('parent.payments.index', [
                'students'    => $students,
                'student'     => null,
                'fees'        => collect(),
                'payments'    => collect(),
                'installments' => collect(),
                'ledger'      => null,
            ]);
        }

        // Zero-trust: verify student is genuinely linked to this parent
        $student = $students->firstWhere('id', $selectedStudentId);
        if (!$student) {
            abort(403, 'Unauthorized: This student account is not linked to your parent profile.');
        }

        // Authoritative itemized ledger
        $ledger = $this->ledgerService->getStudentLedger($student);

        $fees = StudentFee::with(['feeStructure', 'schoolYear'])
            ->where('student_id', $student->id)
            ->get();

        // Only show posted and pending payments (voided payments are segregated)
        $payments = Payment::with([
            'studentFee.feeStructure',
            'allocations.studentFee.feeStructure'
        ])
            ->where('student_id', $student->id)
            ->whereIn('status', [Payment::STATUS_POSTED, Payment::STATUS_PENDING_VERIFICATION])
            ->latest('payment_date')
            ->latest('id')
            ->get();

        $installments = StudentInstallment::where('student_id', $student->id)
            ->orderBy('installment_number', 'asc')
            ->get();

        return view('parent.payments.index', compact(
            'students',
            'student',
            'fees',
            'payments',
            'installments',
            'ledger'
        ));
    }

    /**
     * Display the official Pupil's Accounting File for the parent's linked child.
     */
    public function showAccountingFile(Request $request, \App\Models\Student $student)
    {
        $parent = $request->attributes->get('parent');

        // Zero-trust anti-IDOR: verify student is genuinely linked to this parent
        $isLinked = $parent->students()->where('students.id', $student->id)->exists();
        if (!$isLinked) {
            abort(403, 'Unauthorized: This student account is not linked to your parent profile.');
        }

        $schoolYearId = $request->input('school_year_id') ?: ($student->school_year_id ?: \App\Models\SchoolYear::where('is_current', true)->value('id'));
        $accountingFile = $this->ledgerService->getPupilAccountingFile($student, $schoolYearId);

        return view('parent.accounting_file', compact('accountingFile', 'student'));
    }
}
