<?php

namespace Tests\Feature\Admin;

use Tests\TestCase;
use App\Models\User;
use App\Models\Student;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\FeeStructure;
use App\Models\StudentFee;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;

class FinancialModuleIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name'       => 'Master Admin',
            'first_name' => 'Master',
            'last_name'  => 'Admin',
            'email'      => 'admin@ccalipacity.edu.ph',
            'password'   => bcrypt('password'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);
    }

    public function test_parent_billing_route_resolves_and_redirects(): void
    {
        $parentUser = User::create([
            'name'       => 'Test Parent',
            'first_name' => 'Test',
            'last_name'  => 'Parent',
            'email'      => 'testparent@gmail.com',
            'password'   => bcrypt('password'),
            'role'       => 'parent',
            'is_active'  => true,
        ]);

        ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Test',
            'last_name'  => 'Parent',
            'email'      => 'testparent@gmail.com',
        ]);

        $response = $this->actingAs($parentUser)->get(route('parent.billing.index'));
        $response->assertOk();
    }

    public function test_billing_reminders_dispatch_without_route_error(): void
    {
        $admin = $this->createAdmin();

        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'student_number'    => 'STU-REMIND-01',
            'first_name'        => 'Remind',
            'last_name'         => 'Child',
            'grade_level'       => 'Grade 8',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        $fee = FeeStructure::create([
            'name'           => 'Tuition Fee',
            'grade_level'    => 'Grade 8',
            'school_year_id' => $sy->id,
            'amount'         => 15000.00,
            'fee_type'       => 'Tuition',
        ]);

        StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $fee->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 15000.00,
            'amount_paid'      => 0.00,
            'balance'          => 15000.00,
            'status'           => 'unpaid',
        ]);

        $parent = ParentRecord::create([
            'first_name' => 'Parent',
            'last_name'  => 'User',
            'email'      => 'remindparent@test.com',
        ]);
        $parent->students()->attach($student->id, ['relationship' => 'Mother']);

        // Test dispatching billing reminders
        $response = $this->actingAs($admin)->post(route('admin.reminders.dispatch'), [
            'type'    => 'billing',
            'channel' => 'both',
        ]);

        $response->assertRedirect(route('admin.reminders.index'));
        $response->assertSessionHas('success');
    }

    public function test_parent_dashboard_accurately_aggregates_multiple_fees(): void
    {
        $parentUser = User::create([
            'name'       => 'MultiFee Parent',
            'first_name' => 'MultiFee',
            'last_name'  => 'Parent',
            'email'      => 'multifee@test.com',
            'password'   => bcrypt('password'),
            'role'       => 'parent',
            'is_active'  => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'MultiFee',
            'last_name'  => 'Parent',
            'email'      => 'multifee@test.com',
        ]);

        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'student_number'    => 'STU-MULTI-01',
            'first_name'        => 'Kid',
            'last_name'         => 'One',
            'grade_level'       => 'Grade 3',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
            'payment_scheme'    => 'full_payment',
        ]);

        $parentRecord->students()->attach($student->id, ['relationship' => 'Father']);

        $fee1 = FeeStructure::create([
            'name'           => 'Tuition',
            'grade_level'    => 'Grade 3',
            'school_year_id' => $sy->id,
            'amount'         => 20000.00,
            'fee_type'       => 'Tuition',
        ]);

        $fee2 = FeeStructure::create([
            'name'           => 'OSF',
            'grade_level'    => 'Grade 3',
            'school_year_id' => $sy->id,
            'amount'         => 5000.00,
            'fee_type'       => 'OSF',
        ]);

        StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $fee1->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 20000.00,
            'amount_paid'      => 5000.00,
            'balance'          => 15000.00,
            'status'           => 'partial',
        ]);

        StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $fee2->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 5000.00,
            'amount_paid'      => 1000.00,
            'balance'          => 4000.00,
            'status'           => 'partial',
        ]);

        $response = $this->actingAs($parentUser)->get(route('parent.dashboard'));
        $response->assertStatus(200);

        // Sum should be 20,000 + 5,000 = 25,000 assessed, 19,000 balance
        $response->assertSee('25,000.00');
        $response->assertSee('19,000.00');
    }

    public function test_recording_payment_updates_ledger_and_logs_audit_trail(): void
    {
        $admin = $this->createAdmin();

        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'student_number'    => 'STU-PAY-01',
            'first_name'        => 'Payment',
            'last_name'         => 'Student',
            'grade_level'       => 'Grade 4',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        $fee = FeeStructure::create([
            'name'           => 'Grade 4 Tuition',
            'grade_level'    => 'Grade 4',
            'school_year_id' => $sy->id,
            'amount'         => 10000.00,
            'fee_type'       => 'Tuition',
        ]);

        $studentFee = StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $fee->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 10000.00,
            'amount_paid'      => 0.00,
            'balance'          => 10000.00,
            'status'           => 'unpaid',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'student_fee_id' => $studentFee->id,
            'amount'         => 4000.00,
            'payment_date'   => '2026-06-15',
            'payment_method' => 'gcash',
            'or_number'      => 'OR-2026-8888',
            'remarks'        => 'Partial Enrollment Payment',
        ]);

        $response->assertRedirect(route('admin.payments.index'));

        $studentFee->refresh();
        $this->assertEquals(4000.00, $studentFee->amount_paid);
        $this->assertEquals(6000.00, $studentFee->balance);
        $this->assertEquals('partial', $studentFee->status);

        $this->assertDatabaseHas('payments', [
            'or_number'      => 'OR-2026-8888',
            'amount'         => 4000.00,
            'payment_method' => 'gcash',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'PAYMENT_RECORDED',
        ]);
    }

    public function test_student_show_page_displays_financial_ledger(): void
    {
        $admin = $this->createAdmin();

        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'student_number'    => 'STU-SHOWLEDGER-01',
            'first_name'        => 'Ledger',
            'last_name'         => 'Inspector',
            'grade_level'       => 'Grade 6',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        $fee = FeeStructure::create([
            'name'           => 'Grade 6 Tuition',
            'grade_level'    => 'Grade 6',
            'school_year_id' => $sy->id,
            'amount'         => 18000.00,
            'fee_type'       => 'Tuition',
        ]);

        StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $fee->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 18000.00,
            'amount_paid'      => 3000.00,
            'balance'          => 15000.00,
            'status'           => 'partial',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.students.show', $student));
        $response->assertStatus(200);
        $response->assertSee('Student Financial Ledger & Payment History');
        $response->assertSee('Grade 6 Tuition');
        $response->assertSee('18,000.00');
        $response->assertSee('15,000.00');
        $response->assertSee('Record Payment');
    }

    public function test_record_payment_with_breakdown_allocations_and_single_fee_does_not_500(): void
    {
        $admin = $this->createAdmin();

        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'student_number'    => 'STU-BRK-01',
            'first_name'        => 'Breakdown',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 4',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        // Only 1 Tuition Fee structure exists for this student
        $fee = FeeStructure::create([
            'name'           => 'Tuition Fee (SY 2026-2027)',
            'grade_level'    => 'Grade 4',
            'school_year_id' => $sy->id,
            'amount'         => 19000.00,
            'fee_type'       => 'tuition',
        ]);

        $studentFee = StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $fee->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 19000.00,
            'amount_paid'      => 0.00,
            'balance'          => 19000.00,
            'status'           => 'unpaid',
        ]);

        // Submit payment with all three breakdown columns (tuition_amount, osf_amount, others_amount)
        // and blank or_number while alphanumeric ORs exist
        Payment::create([
            'student_id'     => $student->id,
            'student_fee_id' => $studentFee->id,
            'amount'         => 1000.00,
            'payment_date'   => '2026-06-01',
            'payment_method' => 'cash',
            'or_number'      => 'OR-2026-1145',
            'status'         => Payment::STATUS_POSTED,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'student_id'     => $student->id,
            'student_fee_id' => $studentFee->id,
            'amount'         => 3500.00,
            'tuition_amount' => 2000.00,
            'osf_amount'     => 1000.00,
            'others_amount'  => 500.00,
            'period_label'   => 'Upon Enrollment',
            'payment_date'   => '2026-06-15',
            'payment_method' => 'cash',
            'or_number'      => '',
            'remarks'        => 'Combined Breakdown Payment',
        ]);

        $response->assertRedirect(route('admin.payments.index'));
        $response->assertSessionHas('success');

        $studentFee->refresh();
        $this->assertEquals(3500.00, (float) $studentFee->amount_paid);
        $this->assertEquals(15500.00, (float) $studentFee->balance);
    }

    public function test_record_payment_duplicate_and_voided_or_and_update_do_not_throw_lazy_loading_500(): void
    {
        $admin = $this->createAdmin();

        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'student_number'    => 'STU-DUP-01',
            'first_name'        => 'Duplicate',
            'last_name'         => 'Check',
            'grade_level'       => 'Grade 5',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
            'payment_scheme'    => 'installment',
        ]);

        $fee = FeeStructure::create([
            'name'           => 'Other School Fees (SY 2026-2027)',
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
            'amount'         => 11900.00,
            'fee_type'       => 'other',
        ]);

        $studentFee = StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $fee->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 11900.00,
            'amount_paid'      => 0.00,
            'balance'          => 11900.00,
            'status'           => 'unpaid',
        ]);

        // 1. Record initial payment with OSF breakdown matching "Other School Fees" (fee_type = 'other')
        $res1 = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'student_id'     => $student->id,
            'student_fee_id' => $studentFee->id,
            'amount'         => 2000.00,
            'osf_amount'     => 2000.00,
            'payment_date'   => '2026-06-15',
            'payment_method' => 'cash',
            'or_number'      => '10050',
            'remarks'        => 'OSF Downpayment',
        ]);
        $res1->assertRedirect(route('admin.payments.index'));

        $payment = Payment::where('or_number', '10050')->firstOrFail();

        // 2. Duplicate OR submission should return validation error on or_number, NOT 500 LazyLoadingViolationException
        $resDup = $this->from(route('admin.payments.create'))
            ->actingAs($admin)
            ->post(route('admin.payments.store'), [
                'student_id'     => $student->id,
                'student_fee_id' => $studentFee->id,
                'amount'         => 1000.00,
                'payment_date'   => '2026-06-16',
                'payment_method' => 'cash',
                'or_number'      => '10050',
                'remarks'        => 'Accidental Duplicate OR',
            ]);
        $resDup->assertRedirect(route('admin.payments.create'));
        $resDup->assertSessionHasErrors(['or_number']);

        // 3. Updating payment via PUT /admin/payments/{payment} should succeed without LazyLoadingViolationException
        $resUpdate = $this->actingAs($admin)->put(route('admin.payments.update', $payment), [
            'amount'         => 2500.00,
            'payment_date'   => '2026-06-15',
            'payment_method' => 'cash',
            'or_number'      => '10050',
            'remarks'        => 'Updated OSF Downpayment',
        ]);
        $resUpdate->assertRedirect(route('admin.payments.index'));
        $this->assertEquals(2500.00, (float) $studentFee->fresh()->amount_paid);

        // 4. Void payment and re-encode with the same OR #10050 (must not crash with 1062 Duplicate entry)
        $this->actingAs($admin)->delete(route('admin.payments.destroy', $payment), [
            'reason' => 'Re-encoding receipt',
        ]);

        $resReEncode = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'student_id'     => $student->id,
            'student_fee_id' => $studentFee->id,
            'amount'         => 3000.00,
            'payment_date'   => '2026-06-15',
            'payment_method' => 'cash',
            'or_number'      => '10050',
            'remarks'        => 'Re-encoded OSF Downpayment',
        ]);
        $resReEncode->assertRedirect(route('admin.payments.index'));
        $this->assertEquals(3000.00, (float) $studentFee->fresh()->amount_paid);
    }

    /**
     * Test multi-fee cards encoding: processes multiple fee accounts (Tuition + OSF)
     * in a single cashier transaction with 1 Official Receipt and itemized allocations.
     */
    public function test_multi_fee_cards_payment_encoding_processes_multiple_fees_atomically(): void
    {
        $admin = $this->createAdmin();

        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'student_number'    => 'STU-MULTIFEE-01',
            'first_name'        => 'Juan',
            'last_name'         => 'Multi',
            'grade_level'       => 'Grade 4',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
            'payment_scheme'    => 'installment',
        ]);

        $feeTuition = FeeStructure::create([
            'name'           => 'Tuition Fee (SY 2026-2027)',
            'grade_level'    => 'Grade 4',
            'school_year_id' => $sy->id,
            'amount'         => 19000.00,
            'fee_type'       => 'tuition',
        ]);

        $feeOsf = FeeStructure::create([
            'name'           => 'Other School Fees (SY 2026-2027)',
            'grade_level'    => 'Grade 4',
            'school_year_id' => $sy->id,
            'amount'         => 11900.00,
            'fee_type'       => 'other',
        ]);

        $studentFeeTuition = StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $feeTuition->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 19000.00,
            'amount_paid'      => 0.00,
            'balance'          => 19000.00,
            'status'           => 'unpaid',
        ]);

        $studentFeeOsf = StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $feeOsf->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 11900.00,
            'amount_paid'      => 0.00,
            'balance'          => 11900.00,
            'status'           => 'unpaid',
        ]);

        // Post multi-fee card transaction (Tuition: ₱1,700, OSF: ₱1,000 => Total: ₱2,700)
        $response = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'student_id'       => $student->id,
            'payment_date'     => '2026-09-15',
            'payment_method'   => 'cash',
            'or_number'        => '20001',
            'general_remarks'  => 'Window payment OTC',
            'fees' => [
                [
                    'student_fee_id' => $studentFeeTuition->id,
                    'amount'         => 1700.00,
                    'kind'           => 'Sep. Tuition Fee',
                    'selected'       => '1',
                ],
                [
                    'student_fee_id' => $studentFeeOsf->id,
                    'amount'         => 1000.00,
                    'kind'           => 'Aug. OSF',
                    'selected'       => '1',
                ],
            ],
        ]);

        $response->assertRedirect(route('admin.payments.index'));
        $response->assertSessionHas('success');

        // Verify single Payment record created with total collection
        $payment = Payment::where('or_number', '20001')->firstOrFail();
        $this->assertEquals(2700.00, (float) $payment->amount);
        $this->assertEquals('cash', $payment->payment_method);
        $this->assertStringContainsString('Sep. Tuition Fee, Aug. OSF', $payment->remarks);
        $this->assertStringContainsString('Window payment OTC', $payment->remarks);

        // Verify allocations
        $this->assertCount(2, $payment->allocations);

        $tuitionAlloc = $payment->allocations->firstWhere('student_fee_id', $studentFeeTuition->id);
        $this->assertNotNull($tuitionAlloc);
        $this->assertEquals(1700.00, (float) $tuitionAlloc->amount);
        $this->assertEquals('tuition', $tuitionAlloc->fee_category);
        $this->assertEquals('Sep. Tuition Fee', $tuitionAlloc->period_label);

        $osfAlloc = $payment->allocations->firstWhere('student_fee_id', $studentFeeOsf->id);
        $this->assertNotNull($osfAlloc);
        $this->assertEquals(1000.00, (float) $osfAlloc->amount);
        $this->assertEquals('osf', $osfAlloc->fee_category);
        $this->assertEquals('Aug. OSF', $osfAlloc->period_label);

        // Verify balances recalculated on both StudentFee records
        $this->assertEquals(1700.00, (float) $studentFeeTuition->fresh()->amount_paid);
        $this->assertEquals(17300.00, (float) $studentFeeTuition->fresh()->balance);
        $this->assertEquals('partial', $studentFeeTuition->fresh()->status);

        $this->assertEquals(1000.00, (float) $studentFeeOsf->fresh()->amount_paid);
        $this->assertEquals(10900.00, (float) $studentFeeOsf->fresh()->balance);
        $this->assertEquals('partial', $studentFeeOsf->fresh()->status);
    }

    /**
     * Test multi-fee cards encoding rejects payment exceeding remaining balance.
     */
    public function test_multi_fee_cards_payment_encoding_rejects_exceeding_balance(): void
    {
        $admin = $this->createAdmin();

        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'student_number'    => 'STU-MULTIFEE-02',
            'first_name'        => 'Exceed',
            'last_name'         => 'Test',
            'grade_level'       => 'Grade 3',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        $fee = FeeStructure::create([
            'name'           => 'Graduation Fee',
            'grade_level'    => 'Grade 3',
            'school_year_id' => $sy->id,
            'amount'         => 1500.00,
            'fee_type'       => 'other',
        ]);

        $studentFee = StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $fee->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 1500.00,
            'amount_paid'      => 0.00,
            'balance'          => 1500.00,
            'status'           => 'unpaid',
        ]);

        $response = $this->from(route('admin.payments.create'))
            ->actingAs($admin)
            ->post(route('admin.payments.store'), [
                'student_id'     => $student->id,
                'payment_date'   => '2026-09-15',
                'payment_method' => 'cash',
                'or_number'      => '20002',
                'fees' => [
                    [
                        'student_fee_id' => $studentFee->id,
                        'amount'         => 2000.00, // Exceeds 1500 balance
                        'kind'           => 'Graduation Fee',
                        'selected'       => '1',
                    ],
                ],
            ]);

        $response->assertRedirect(route('admin.payments.create'));
        $response->assertSessionHasErrors(['fees']);
    }

    /**
     * Test payment create page renders the 4-step wireframe layout.
     */
    public function test_payment_create_view_renders_three_step_encoding_workflow(): void
    {
        $admin = $this->createAdmin();

        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'student_number'    => 'STU-UI-01',
            'first_name'        => 'Wireframe',
            'last_name'         => 'TestLearner',
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.payments.create'));

        $response->assertOk();
        // Top row
        $response->assertSee('Grade Level');
        $response->assertSee('Student Name');

        // Step 1 assertions
        $response->assertSee('STEP 1:');
        $response->assertSee('BALANCES');
        $response->assertSee('step1_balances_wrapper');

        // Step 2 assertions
        $response->assertSee('STEP 2:');
        $response->assertSee('DATE:');
        $response->assertSee('OR:');
        $response->assertSee('input_payment_date');
        $response->assertSee('input_or_number');

        // Step 3 assertions
        $response->assertSee('STEP 3:');
        $response->assertSee('DESCRIPTION');
        $response->assertSee('step3_payments_wrapper');

        // Step 4 assertions
        $response->assertSee('STEP 4:');
        $response->assertSee('MODE OF PAYMENT');

        // Total & Actions
        $response->assertSee('TOTAL:');
        $response->assertSee('grand_total_display');
        $response->assertSee('ENCODE');
        $response->assertSee('CANCEL');
    }

    /**
     * Test fee structure update automatically syncs student fees, balances, and installment plans.
     */
    public function test_fee_structure_amount_update_syncs_student_fees_and_recalculates_balances(): void
    {
        $admin = $this->createAdmin();

        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $fee = FeeStructure::create([
            'name'           => 'Annual Activity Fee',
            'grade_level'    => 'Grade 2',
            'school_year_id' => $sy->id,
            'amount'         => 3000.00,
            'fee_type'       => 'Activity',
        ]);

        $student1 = Student::create([
            'student_number'    => 'STU-SYNC-01',
            'first_name'        => 'First',
            'last_name'         => 'SyncKid',
            'grade_level'       => 'Grade 2',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        $studentFee1 = StudentFee::create([
            'student_id'       => $student1->id,
            'fee_structure_id' => $fee->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 3000.00,
            'amount_paid'      => 1000.00,
            'balance'          => 2000.00,
            'status'           => 'partial',
        ]);

        $student2 = Student::create([
            'student_number'    => 'STU-SYNC-02',
            'first_name'        => 'Second',
            'last_name'         => 'SyncKid',
            'grade_level'       => 'Grade 2',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        $studentFee2 = StudentFee::create([
            'student_id'       => $student2->id,
            'fee_structure_id' => $fee->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 3000.00,
            'amount_paid'      => 0.00,
            'balance'          => 3000.00,
            'status'           => 'unpaid',
        ]);

        // Admin updates fee amount from 3,000 to 4,500
        $response = $this->actingAs($admin)->put(route('admin.fees.update', $fee), [
            'name'           => 'Annual Activity Fee',
            'fee_type'       => 'Activity',
            'grade_level'    => 'Grade 2',
            'school_year_id' => $sy->id,
            'amount'         => 4500.00,
            'description'    => 'Updated activity fee amount',
        ]);

        $response->assertRedirect(route('admin.fees.index'));
        $response->assertSessionHas('success');

        // Verify student fees synchronized
        $studentFee1->refresh();
        $this->assertEquals(4500.00, (float) $studentFee1->total_amount);
        $this->assertEquals(1000.00, (float) $studentFee1->amount_paid);
        $this->assertEquals(3500.00, (float) $studentFee1->balance);
        $this->assertEquals('partial', $studentFee1->status);

        $studentFee2->refresh();
        $this->assertEquals(4500.00, (float) $studentFee2->total_amount);
        $this->assertEquals(0.00, (float) $studentFee2->amount_paid);
        $this->assertEquals(4500.00, (float) $studentFee2->balance);
        $this->assertEquals('unpaid', $studentFee2->status);
    }

    /**
     * Test payment create runs gap fee assessment and exposes all fees in Step 3.
     */
    public function test_payment_create_runs_gap_fee_assessment_and_exposes_all_fees(): void
    {
        $admin = $this->createAdmin();

        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'student_number'    => 'STU-GAP-01',
            'first_name'        => 'GapTest',
            'last_name'         => 'Pupil',
            'grade_level'       => 'Grade 4',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        // Student only has Tuition assessed initially
        $tuitionFee = FeeStructure::create([
            'name'           => 'Tuition Fee',
            'grade_level'    => 'Grade 4',
            'school_year_id' => $sy->id,
            'amount'         => 25000.00,
            'fee_type'       => 'Tuition',
        ]);

        StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $tuitionFee->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 25000.00,
            'amount_paid'      => 0.00,
            'balance'          => 25000.00,
            'status'           => 'unpaid',
        ]);

        // Later, admin adds Robotics & Activity Fee to Grade 4
        $roboticsFee = FeeStructure::create([
            'name'           => 'Robotics Lab Fee',
            'grade_level'    => 'Grade 4',
            'school_year_id' => $sy->id,
            'amount'         => 3500.00,
            'fee_type'       => 'other',
        ]);

        $activityFee = FeeStructure::create([
            'name'           => 'Activity Fee',
            'grade_level'    => 'Grade 4',
            'school_year_id' => $sy->id,
            'amount'         => 2000.00,
            'fee_type'       => 'Activity',
        ]);

        // Cashier opens payment encoding targeting this student
        $response = $this->actingAs($admin)->get(route('admin.payments.create', ['student_id' => $student->id]));
        $response->assertOk();

        // The student should now have all 3 fee structures assessed via idempotent assessStudent gap fill
        $this->assertDatabaseHas('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $roboticsFee->id,
            'total_amount'     => 3500.00,
        ]);

        $this->assertDatabaseHas('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $activityFee->id,
            'total_amount'     => 2000.00,
        ]);

        // Response should include the fee structures in JS dataset
        $response->assertSee('Robotics Lab Fee');
        $response->assertSee('Activity Fee');
        $response->assertSee('Tuition Fee');
    }
}
