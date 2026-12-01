<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Services\Finance\LedgerReconciliationService;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    public function __construct(
        protected LedgerReconciliationService $ledgerService
    ) {}

    public function index()
    {
        $user = Auth::user();

        // Zero-trust: scope strictly to the authenticated user's own student record
        $student = Student::where('user_id', $user->id)->first();

        if (!$student) {
            return back()->with('error', 'Student profile not linked to this account.');
        }

        // Authoritative itemized ledger
        $ledger = $this->ledgerService->getStudentLedger($student);

        $fees = StudentFee::with(['feeStructure', 'schoolYear'])
            ->where('student_id', $student->id)
            ->get();

        // Only show posted payments to student (hide voided details for privacy)
        $payments = Payment::with([
            'studentFee.feeStructure',
            'allocations.studentFee.feeStructure'
        ])
            ->where('student_id', $student->id)
            ->where('status', Payment::STATUS_POSTED)
            ->latest('payment_date')
            ->latest('id')
            ->get();

        $installments = StudentInstallment::where('student_id', $student->id)
            ->orderBy('installment_number', 'asc')
            ->get();

        return view('student.payments.index', compact(
            'student',
            'fees',
            'payments',
            'installments',
            'ledger'
        ));
    }
}
