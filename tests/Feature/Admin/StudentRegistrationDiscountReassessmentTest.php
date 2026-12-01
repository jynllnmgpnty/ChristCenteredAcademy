<?php

namespace Tests\Feature\Admin;

use App\Models\Discount;
use App\Models\FeeStructure;
use App\Models\InstallmentPolicy;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentRegistrationDiscountReassessmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $schoolYear;
    private FeeStructure $tuitionFee;
    private FeeStructure $miscFee;
    private Discount $tuitionDiscount;
    private Discount $osfDiscount;
    private InstallmentPolicy $installmentPolicy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'       => 'Admin Finance',
            'first_name' => 'Admin',
            'last_name'  => 'Finance',
            'email'      => 'admin.finance@test.com',
            'role'       => 'admin',
            'password'   => bcrypt('password'),
            'is_active'  => true,
        ]);

        $this->schoolYear = SchoolYear::create([
            'name'       => 'S.Y. 2026-2027',
            'start_date' => '2026-06-01',
            'end_date'   => '2027-03-31',
            'is_current' => true,
        ]);

        // Fee Structures for Grade 1
        $this->tuitionFee = FeeStructure::create([
            'name'           => 'Tuition Fee - Grade 1',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'fee_type'       => 'tuition',
            'amount'         => 20000.00,
            'is_active'      => true,
        ]);

        $this->miscFee = FeeStructure::create([
            'name'           => 'Miscellaneous Fee - Grade 1',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'fee_type'       => 'osf',
            'amount'         => 5000.00,
            'is_active'      => true,
        ]);

        // Discount: 20% on Tuition
        $this->tuitionDiscount = Discount::create([
            'name'                  => '2nd Child 20% Tuition Discount',
            'code'                  => 'DISC-2ND-CHILD',
            'description'           => '20% deduction on tuition fee',
            'type'                  => Discount::TYPE_PERCENTAGE,
            'amount'                => 20.00,
            'applies_to_category'   => 'Tuition',
            'applicable_grade_level'=> null,
            'school_year_id'        => $this->schoolYear->id,
            'is_combinable'         => false,
            'requires_approval'     => false,
            'is_active'             => true,
        ]);

        // Installment Policy for Grade 1 (Downpayment: 5,000, 10 monthly terms)
        $this->installmentPolicy = InstallmentPolicy::create([
            'name'                   => 'Grade 1 Standard 10-Month Plan',
            'grade_level'            => 'Grade 1',
            'school_year_id'         => $this->schoolYear->id,
            'payment_scheme'         => 'installment',
            'downpayment_amount'     => 5000.00,
            'number_of_installments' => 10,
            'frequency'              => 'monthly',
            'due_day_of_month'       => 15,
            'is_active'              => true,
        ]);
    }

    public function test_registration_form_displays_discount_code_input(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.students.create'));

        $response->assertStatus(200);
        $response->assertSee('name="discount_code"', false);
        $response->assertSee('id="discount_code_input"', false);
        $response->assertSee('View Policies');
    }

    public function test_ajax_validates_active_discount_code_and_detects_invalid(): void
    {
        // 1. Valid code
        $validResp = $this->actingAs($this->admin)->postJson(route('admin.discounts.validate-code'), [
            'code'        => 'DISC-2ND-CHILD',
            'grade_level' => 'Grade 1',
        ]);

        $validResp->assertStatus(200);
        $validResp->assertJson([
            'valid' => true,
            'discount' => [
                'code' => 'DISC-2ND-CHILD',
                'name' => '2nd Child 20% Tuition Discount',
            ],
        ]);

        // 2. Invalid code
        $invalidResp = $this->actingAs($this->admin)->postJson(route('admin.discounts.validate-code'), [
            'code' => 'NON-EXISTENT-CODE',
        ]);

        $invalidResp->assertStatus(200);
        $invalidResp->assertJson(['valid' => false]);
    }

    public function test_registering_student_with_discount_code_reassesses_fees_and_reduces_balance(): void
    {
        $payload = [
            'first_name'         => 'Juan',
            'last_name'          => 'Dela Cruz',
            'student_number'     => '2026-0101',
            'grade_level'        => 'Grade 1',
            'school_year_id'     => $this->schoolYear->id,
            'payment_scheme'     => 'installment',
            'discount_code'      => 'DISC-2ND-CHILD',
            'enrollment_status'  => 'enrolled',
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.students.store'), $payload);

        $response->assertRedirect();

        $student = Student::where('student_number', '2026-0101')->first();
        $this->assertNotNull($student);
        $this->assertEquals('DISC-2ND-CHILD', $student->discount_code);

        // Verify Tuition Fee has 20% discount applied: 20% of 20,000 = 4,000 discount
        $tuitionStudentFee = StudentFee::where('student_id', $student->id)
            ->where('fee_structure_id', $this->tuitionFee->id)
            ->first();

        $this->assertNotNull($tuitionStudentFee);
        $this->assertEquals(20000.00, (float)$tuitionStudentFee->total_amount);
        $this->assertEquals(4000.00, (float)$tuitionStudentFee->discount_amount);
        $this->assertEquals(16000.00, (float)$tuitionStudentFee->balance);

        // Misc fee has no discount: 5,000
        $miscStudentFee = StudentFee::where('student_id', $student->id)
            ->where('fee_structure_id', $this->miscFee->id)
            ->first();
        $this->assertEquals(5000.00, (float)$miscStudentFee->balance);

        // Overall balance: 16,000 + 5,000 = 21,000 (instead of standard 25,000)
        $totalBalance = StudentFee::where('student_id', $student->id)->sum('balance');
        $this->assertEquals(21000.00, (float)$totalBalance);

        // Verify installments were re-amortized across 10 monthly terms:
        // Total Net: 21,000. Downpayment: 5,000. Remaining balance: 16,000 across 10 terms = 1,600 / month!
        $monthlyTerms = StudentInstallment::where('student_id', $student->id)
            ->where('installment_number', '>', 1)
            ->get();

        $this->assertCount(10, $monthlyTerms);
        foreach ($monthlyTerms as $term) {
            $this->assertEquals(1600.00, (float)$term->expected_amount);
        }
    }

    public function test_printable_cca_sis_form_never_contains_discount_code_or_fees(): void
    {
        $student = Student::create([
            'first_name'        => 'Maria',
            'last_name'         => 'Clara',
            'student_number'    => '2026-0102',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->schoolYear->id,
            'payment_scheme'    => 'installment',
            'discount_code'     => 'DISC-2ND-CHILD',
            'enrollment_status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.students.information-sheet', $student));

        $response->assertStatus(200);
        $response->assertSee('STUDENT INFORMATION SHEET');
        $response->assertSee('Maria');
        $response->assertSee('Clara');

        // Assert strictly that discount code and financial amounts DO NOT appear on the printable document
        $response->assertDontSee('DISC-2ND-CHILD');
        $response->assertDontSee('2nd Child 20% Tuition Discount');
        $response->assertDontSee('Tuition Fee - Grade 1');
    }

    public function test_admin_can_edit_and_update_payment_without_500_error(): void
    {
        $student = Student::create([
            'first_name'        => 'Pedro',
            'last_name'         => 'Penduko',
            'student_number'    => '2026-0103',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->schoolYear->id,
            'payment_scheme'    => 'installment',
            'enrollment_status' => 'enrolled',
        ]);

        $studentFee = StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $this->tuitionFee->id,
            'school_year_id'   => $this->schoolYear->id,
            'total_amount'     => 20000.00,
            'amount_paid'      => 5000.00,
            'balance'          => 15000.00,
            'status'           => 'partial',
        ]);

        $payment = Payment::create([
            'student_id'       => $student->id,
            'student_fee_id'   => $studentFee->id,
            'amount'           => 5000.00,
            'payment_date'     => now()->toDateString(),
            'payment_method'   => 'cash',
            'or_number'        => 'OR-TEST-0099',
            'status'           => Payment::STATUS_POSTED,
            'processed_by'     => $this->admin->id,
        ]);

        // 1. Visit Edit Payment
        $editResp = $this->actingAs($this->admin)->get(route('admin.payments.edit', $payment));
        $editResp->assertStatus(200);
        $editResp->assertSee('Edit Payment Record');
        $editResp->assertSee('OR-TEST-0099');

        // 2. Update Payment
        $updateResp = $this->actingAs($this->admin)->put(route('admin.payments.update', $payment), [
            'amount'           => 6000.00,
            'payment_date'     => now()->toDateString(),
            'payment_method'   => 'gcash',
            'or_number'        => 'OR-TEST-0099',
            'reference_number' => 'GCASH-998877',
            'remarks'          => 'Updated cashier record',
        ]);

        $updateResp->assertRedirect(route('admin.payments.index'));
        $payment->refresh();
        $this->assertEquals(6000.00, (float)$payment->amount);
        $this->assertEquals('gcash', $payment->payment_method);
        $this->assertEquals('GCASH-998877', $payment->reference_number);

        // 3. Visit Show Payment Receipt
        $showResp = $this->actingAs($this->admin)->get(route('admin.payments.show', $payment));
        $showResp->assertStatus(200);
        $showResp->assertSee('Official Payment Receipt');
        $showResp->assertSee('OR-TEST-0099');
        $showResp->assertSee('GCASH-998877');
    }

    public function test_full_tuition_subsidy_marks_fee_as_paid_with_zero_balance(): void
    {
        $pastorDiscount = Discount::create([
            'name'                => 'Full Dependent 100% Tuition Waiver',
            'code'                => 'DISC-FULL-WAIVER',
            'type'                => 'percentage',
            'amount'              => 100.00,
            'applies_to_category' => 'Tuition',
            'is_combinable'       => false,
            'is_active'           => true,
            'school_year_id'      => $this->schoolYear->id,
        ]);

        $feeManager = app(\App\Services\Finance\FeeAssessmentManager::class);

        $student = Student::create([
            'first_name'        => 'Juan',
            'last_name'         => 'De La Cruz',
            'student_number'    => '2026-0104',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->schoolYear->id,
            'payment_scheme'    => 'installment',
            'discount_code'     => 'DISC-FULL-WAIVER',
            'enrollment_status' => 'enrolled',
        ]);

        $feeManager->assessStudent($student, $this->schoolYear->id);

        $tuitionFee = StudentFee::where('student_id', $student->id)
            ->where('fee_structure_id', $this->tuitionFee->id)
            ->first();

        $this->assertNotNull($tuitionFee);
        $this->assertEquals(20000.00, (float)$tuitionFee->total_amount);
        $this->assertEquals(20000.00, (float)$tuitionFee->discount_amount);
        $this->assertEquals(0.00, (float)$tuitionFee->net_amount);
        $this->assertEquals(0.00, (float)$tuitionFee->balance);
        $this->assertEquals('paid', $tuitionFee->status);

        // Misc fee is untouched: 5,000 balance
        $miscFee = StudentFee::where('student_id', $student->id)
            ->where('fee_structure_id', $this->miscFee->id)
            ->first();
        $this->assertEquals(5000.00, (float)$miscFee->balance);
    }

    public function test_updating_discount_code_replaces_prior_discount_without_combinability_error(): void
    {
        $pastorDiscount = Discount::create([
            'name'                => "Pastor's Child 40% Tuition Discount",
            'code'                => 'DISC-PASTOR-40',
            'type'                => 'percentage',
            'amount'              => 40.00,
            'applies_to_category' => 'Tuition',
            'is_combinable'       => false,
            'is_active'           => true,
            'school_year_id'      => $this->schoolYear->id,
        ]);

        $feeManager = app(\App\Services\Finance\FeeAssessmentManager::class);

        // 1. Initially registered with 20% 2nd child discount
        $student = Student::create([
            'first_name'        => 'Andres',
            'last_name'         => 'Bonifacio',
            'student_number'    => '2026-0105',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->schoolYear->id,
            'payment_scheme'    => 'installment',
            'discount_code'     => 'DISC-2ND-CHILD',
            'enrollment_status' => 'enrolled',
        ]);

        $feeManager->assessStudent($student, $this->schoolYear->id);

        $tuitionFee = StudentFee::where('student_id', $student->id)
            ->where('fee_structure_id', $this->tuitionFee->id)
            ->first();
        $this->assertEquals(4000.00, (float)$tuitionFee->discount_amount);
        $this->assertEquals(16000.00, (float)$tuitionFee->balance);

        // 2. Change discount code to 40% Pastor's Child
        $feeManager->reassessStudentFinancials($student, $this->schoolYear->id, 'DISC-PASTOR-40');

        $tuitionFee->refresh();
        // 40% of 20,000 = 8,000 discount
        $this->assertEquals(8000.00, (float)$tuitionFee->discount_amount);
        $this->assertEquals(12000.00, (float)$tuitionFee->balance);

        // 3. Clear discount code (empty string or null)
        $feeManager->reassessStudentFinancials($student, $this->schoolYear->id, '');

        $tuitionFee->refresh();
        $this->assertEquals(0.00, (float)$tuitionFee->discount_amount);
        $this->assertEquals(20000.00, (float)$tuitionFee->balance);
    }
}

