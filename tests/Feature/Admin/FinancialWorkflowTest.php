<?php

namespace Tests\Feature\Admin;

use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Models\User;
use App\Services\Finance\FeeAssessmentManager;
use App\Services\Finance\InstallmentPlanManager;
use App\Services\Finance\LedgerReconciliationService;
use App\Services\Finance\PaymentPostingService;
use App\Services\Finance\PaymentReversalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinancialWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name'       => 'Cashier Admin',
            'first_name' => 'Cashier',
            'last_name'  => 'Admin',
            'email'      => 'cashier@ccalipacity.edu.ph',
            'password'   => bcrypt('password'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);
    }

    private function setupAcademicData(): array
    {
        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $tuition = FeeStructure::create([
            'name'           => 'Tuition Fee - Grade 1',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $sy->id,
            'amount'         => 17000.00,
            'fee_type'       => 'tuition',
        ]);

        $osf = FeeStructure::create([
            'name'           => 'Other School Fees - Grade 1',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $sy->id,
            'amount'         => 11900.00,
            'fee_type'       => 'other',
        ]);

        $activity = FeeStructure::create([
            'name'           => 'Activity Fee',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $sy->id,
            'amount'         => 1900.00,
            'fee_type'       => 'other',
        ]);

        $robotics = FeeStructure::create([
            'name'           => 'Robotics Fee',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $sy->id,
            'amount'         => 1800.00,
            'fee_type'       => 'other',
        ]);

        $student = Student::create([
            'student_number'    => 'STU-FIN-001',
            'first_name'        => 'Maxine Eliz',
            'last_name'         => 'Siman',
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
            'payment_scheme'    => 'installment',
        ]);

        return [$sy, $student, [$tuition, $osf, $activity, $robotics]];
    }

    public function test_fee_assessment_creates_exact_matching_charges(): void
    {
        [$sy, $student, $templates] = $this->setupAcademicData();

        $manager = app(FeeAssessmentManager::class);
        $result = $manager->assessStudent($student);

        $this->assertTrue($result['success']);
        $this->assertEquals(4, $result['created']);

        // Total: 17000 + 11900 + 1900 + 1800 = 32,600.00 (Matching Maxine Eliz Siman's card!)
        $totalAssessed = StudentFee::where('student_id', $student->id)->sum('total_amount');
        $this->assertEquals(32600.00, (float) $totalAssessed);

        // Deduplication: Re-running assessment creates 0 new fees
        $repeat = $manager->assessStudent($student);
        $this->assertEquals(0, $repeat['created']);
        $this->assertEquals(4, StudentFee::where('student_id', $student->id)->count());
    }

    public function test_payment_posting_records_transaction_and_allocations(): void
    {
        $admin = $this->createAdmin();
        [$sy, $student, $templates] = $this->setupAcademicData();

        app(FeeAssessmentManager::class)->assessStudent($student);

        $osfFee = StudentFee::where('student_id', $student->id)
            ->whereHas('feeStructure', fn($q) => $q->where('name', 'like', '%Other School Fees%'))
            ->first();

        $actFee = StudentFee::where('student_id', $student->id)
            ->whereHas('feeStructure', fn($q) => $q->where('name', 'like', '%Activity Fee%'))
            ->first();

        $postingService = app(PaymentPostingService::class);

        // Downpayment: ₱5,000 OSF + ₱600 Activity Fee = ₱5,600.00 (OR #9493)
        $payment = $postingService->postPayment([
            'student_id'     => $student->id,
            'amount'         => 5600.00,
            'payment_date'   => '2026-05-21',
            'payment_method' => 'cash',
            'or_number'      => '9493',
            'remarks'        => 'Downpayment - OSF & Activity Fee',
            'allocations'    => [
                ['student_fee_id' => $osfFee->id, 'amount' => 5000.00],
                ['student_fee_id' => $actFee->id, 'amount' => 600.00],
            ],
        ], $admin);

        $this->assertEquals('posted', $payment->status);
        $this->assertEquals('9493', $payment->or_number);
        $this->assertEquals(2, $payment->allocations()->count());

        $osfFee->refresh();
        $this->assertEquals(5000.00, (float) $osfFee->amount_paid);
        $this->assertEquals(6900.00, (float) $osfFee->balance);
        $this->assertEquals('partial', $osfFee->status);

        $actFee->refresh();
        $this->assertEquals(600.00, (float) $actFee->amount_paid);
        $this->assertEquals(1300.00, (float) $actFee->balance);
        $this->assertEquals('partial', $actFee->status);
    }

    public function test_duplicate_or_number_is_rejected(): void
    {
        $admin = $this->createAdmin();
        [$sy, $student, $templates] = $this->setupAcademicData();
        app(FeeAssessmentManager::class)->assessStudent($student);

        $osfFee = StudentFee::where('student_id', $student->id)->first();
        $postingService = app(PaymentPostingService::class);

        $postingService->postPayment([
            'student_id'     => $student->id,
            'student_fee_id' => $osfFee->id,
            'amount'         => 1000.00,
            'payment_date'   => '2026-05-21',
            'payment_method' => 'cash',
            'or_number'      => '9999',
        ], $admin);

        // Attempting to post another payment with the same OR number must throw ValidationException
        $this->expectException(ValidationException::class);
        $postingService->postPayment([
            'student_id'     => $student->id,
            'student_fee_id' => $osfFee->id,
            'amount'         => 500.00,
            'payment_date'   => '2026-05-22',
            'payment_method' => 'cash',
            'or_number'      => '9999',
        ], $admin);
    }

    public function test_payment_voiding_preserves_row_and_restores_balances(): void
    {
        $admin = $this->createAdmin();
        [$sy, $student, $templates] = $this->setupAcademicData();
        app(FeeAssessmentManager::class)->assessStudent($student);

        $fee = StudentFee::where('student_id', $student->id)->first();
        $initialBalance = (float) $fee->balance;

        $postingService = app(PaymentPostingService::class);
        $payment = $postingService->postPayment([
            'student_id'     => $student->id,
            'student_fee_id' => $fee->id,
            'amount'         => 2500.00,
            'payment_date'   => '2026-06-15',
            'payment_method' => 'cash',
            'or_number'      => '9573',
        ], $admin);

        $fee->refresh();
        $this->assertEquals(2500.00, (float) $fee->amount_paid);
        $this->assertEquals($initialBalance - 2500.00, (float) $fee->balance);

        // Now void the transaction
        $reversalService = app(PaymentReversalService::class);
        $voidedPayment = $reversalService->voidPayment($payment, $admin, 'Incorrect amount entered by cashier');

        // Payment record is NOT deleted
        $this->assertDatabaseHas('payments', [
            'id'          => $payment->id,
            'status'      => 'voided',
            'voided_by'   => $admin->id,
            'void_reason' => 'Incorrect amount entered by cashier',
        ]);

        $this->assertNotNull($voidedPayment->voided_at);

        // Student fee balances are restored
        $fee->refresh();
        $this->assertEquals(0.00, (float) $fee->amount_paid);
        $this->assertEquals($initialBalance, (float) $fee->balance);
        $this->assertEquals('unpaid', $fee->status);
    }

    public function test_ledger_reconciliation_computes_accurate_net_balances(): void
    {
        $admin = $this->createAdmin();
        [$sy, $student, $templates] = $this->setupAcademicData();

        $assessmentManager = app(FeeAssessmentManager::class);
        $assessmentManager->assessStudent($student);

        // Apply a ₱1,000 Early Bird Discount to Tuition
        $tuitionFee = StudentFee::where('student_id', $student->id)
            ->whereHas('feeStructure', fn($q) => $q->where('fee_type', 'tuition'))
            ->first();

        $assessmentManager->applyDiscount($tuitionFee, 1000.00, 'early_bird', 'Early enrollment ₱1,000 off');

        // Post a ₱5,000 payment
        $postingService = app(PaymentPostingService::class);
        $postingService->postPayment([
            'student_id'     => $student->id,
            'student_fee_id' => $tuitionFee->id,
            'amount'         => 5000.00,
            'payment_date'   => '2026-05-20',
            'payment_method' => 'cash',
            'or_number'      => '9450',
        ], $admin);

        $ledgerService = app(LedgerReconciliationService::class);
        $ledger = $ledgerService->getStudentLedger($student, $sy->id);

        // Gross: 32,600.00 | Discount: 1,000.00 | Net: 31,600.00 | Paid: 5,000.00 | Balance: 26,600.00
        $this->assertEquals(32600.00, $ledger['total_gross_assessed']);
        $this->assertEquals(1000.00, $ledger['total_discounts']);
        $this->assertEquals(31600.00, $ledger['total_net_assessed']);
        $this->assertEquals(5000.00, $ledger['total_posted_paid']);
        $this->assertEquals(26600.00, $ledger['outstanding_balance']);
    }

    public function test_installment_schedule_generation_and_advancement(): void
    {
        $admin = $this->createAdmin();
        [$sy, $student, $templates] = $this->setupAcademicData();
        app(FeeAssessmentManager::class)->assessStudent($student);

        $planManager = app(InstallmentPlanManager::class);
        $preview = $planManager->generatePlanPreview($student, $sy->id, 5600.00);

        $this->assertEquals('installment', $preview['scheme']);
        $this->assertCount(11, $preview['installments']); // Downpayment + 10 monthly terms

        // Save plan
        $planManager->savePlan($student, $sy->id, $preview['installments']);
        $this->assertEquals(11, StudentInstallment::where('student_id', $student->id)->count());

        // Post downpayment of ₱5,600
        $postingService = app(PaymentPostingService::class);
        $postingService->postPayment([
            'student_id'     => $student->id,
            'amount'         => 5600.00,
            'payment_date'   => '2026-05-21',
            'payment_method' => 'cash',
            'or_number'      => '9493',
        ], $admin);

        // Term 1 (Downpayment) must be fully paid
        $term1 = StudentInstallment::where('student_id', $student->id)->where('installment_number', 1)->first();
        $this->assertEquals('paid', $term1->status);
        $this->assertEquals(5600.00, (float) $term1->amount_paid);
        $this->assertEquals(0.00, (float) $term1->balance);
    }
}

