<?php

namespace Tests\Feature\Admin;

use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentEditAllocationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected SchoolYear $schoolYear;
    protected Student $student;
    protected StudentFee $tuitionFee;
    protected StudentFee $osfFee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@ccalipa.edu.ph',
            'password' => bcrypt('AdminSecret123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->schoolYear = SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-03-31',
            'is_current' => true,
        ]);

        $this->student = Student::create([
            'school_year_id' => $this->schoolYear->id,
            'first_name' => 'Rhiane Belle',
            'last_name' => 'Infante',
            'student_number' => '22-051',
            'grade_level' => 'Grade 6',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
        ]);

        $tuitionTemplate = FeeStructure::create([
            'school_year_id' => $this->schoolYear->id,
            'name' => 'Tuition Fee - Grade 6',
            'grade_level' => 'Grade 6',
            'fee_type' => 'tuition',
            'amount' => 15000.00,
            'is_active' => true,
        ]);

        $osfTemplate = FeeStructure::create([
            'school_year_id' => $this->schoolYear->id,
            'name' => 'Other School Fees (OSF) - Grade 6',
            'grade_level' => 'Grade 6',
            'fee_type' => 'osf',
            'amount' => 11000.00,
            'is_active' => true,
        ]);

        $this->tuitionFee = StudentFee::create([
            'student_id' => $this->student->id,
            'fee_structure_id' => $tuitionTemplate->id,
            'school_year_id' => $this->schoolYear->id,
            'total_amount' => 15000.00,
            'amount_paid' => 0.00,
            'balance' => 15000.00,
            'status' => 'unpaid',
        ]);

        $this->osfFee = StudentFee::create([
            'student_id' => $this->student->id,
            'fee_structure_id' => $osfTemplate->id,
            'school_year_id' => $this->schoolYear->id,
            'total_amount' => 11000.00,
            'amount_paid' => 0.00,
            'balance' => 11000.00,
            'status' => 'unpaid',
        ]);
    }

    public function test_payment_edit_screen_renders_all_assessed_fee_cards_and_learner_details(): void
    {
        $payment = Payment::create([
            'student_id' => $this->student->id,
            'student_fee_id' => $this->tuitionFee->id,
            'amount' => 7500.00,
            'payment_date' => '2026-05-25',
            'payment_method' => 'cash',
            'or_number' => '9502',
            'status' => 'posted',
            'remarks' => 'Activity Fee, Aug. OSF, Sep. Tuition Fee',
            'processed_by' => $this->admin->id,
        ]);

        PaymentAllocation::create([
            'payment_id' => $payment->id,
            'student_fee_id' => $this->tuitionFee->id,
            'amount' => 5000.00,
            'fee_category' => 'tuition',
            'period_label' => 'Tuition Fee - Grade 6',
        ]);

        PaymentAllocation::create([
            'payment_id' => $payment->id,
            'student_fee_id' => $this->osfFee->id,
            'amount' => 2500.00,
            'fee_category' => 'osf',
            'period_label' => 'Other School Fees (OSF) - Grade 6',
        ]);

        $this->tuitionFee->recalculateFromAllocations();
        $this->osfFee->recalculateFromAllocations();

        $response = $this->actingAs($this->admin)->get(route('admin.payments.edit', $payment));

        $response->assertOk();
        $response->assertSee('Edit Payment Record #' . $payment->id);
        $response->assertSee('Infante, Rhiane Belle');
        $response->assertSee('22-051');
        $response->assertSee('Tuition Fee - Grade 6');
        $response->assertSee('Other School Fees (OSF) - Grade 6');
        $response->assertSee('9502');
        $response->assertSee('7,500.00');
    }

    public function test_admin_can_reallocate_payment_amounts_across_fee_accounts(): void
    {
        $payment = Payment::create([
            'student_id' => $this->student->id,
            'student_fee_id' => $this->tuitionFee->id,
            'amount' => 7500.00,
            'payment_date' => '2026-05-25',
            'payment_method' => 'cash',
            'or_number' => '9502',
            'status' => 'posted',
            'remarks' => 'Original payment',
            'processed_by' => $this->admin->id,
        ]);

        PaymentAllocation::create([
            'payment_id' => $payment->id,
            'student_fee_id' => $this->tuitionFee->id,
            'amount' => 5000.00,
            'fee_category' => 'tuition',
        ]);

        PaymentAllocation::create([
            'payment_id' => $payment->id,
            'student_fee_id' => $this->osfFee->id,
            'amount' => 2500.00,
            'fee_category' => 'osf',
        ]);

        $this->tuitionFee->recalculateFromAllocations();
        $this->osfFee->recalculateFromAllocations();

        // Reallocate: Tuition 4,000.00, OSF 4,500.00 (Total = 8,500.00)
        $response = $this->actingAs($this->admin)->put(route('admin.payments.update', $payment), [
            'amount' => 8500.00,
            'payment_date' => '2026-05-26',
            'payment_method' => 'gcash',
            'or_number' => '9502-REV',
            'reference_number' => 'GCASH-12345678',
            'remarks' => 'Reallocated: Tuition down, OSF up',
            'allocations' => [
                $this->tuitionFee->id => 4000.00,
                $this->osfFee->id => 4500.00,
            ],
        ]);

        $response->assertRedirect(route('admin.payments.index'));
        $response->assertSessionHas('success');

        $payment->refresh();
        $this->assertEquals(8500.00, (float)$payment->amount);
        $this->assertEquals('9502-REV', $payment->or_number);
        $this->assertEquals('gcash', $payment->payment_method);
        $this->assertEquals('GCASH-12345678', $payment->reference_number);

        // Check updated allocations
        $this->assertEquals(2, $payment->allocations()->count());
        $tuitionAlloc = $payment->allocations()->where('student_fee_id', $this->tuitionFee->id)->first();
        $osfAlloc = $payment->allocations()->where('student_fee_id', $this->osfFee->id)->first();

        $this->assertEquals(4000.00, (float)$tuitionAlloc->amount);
        $this->assertEquals(4500.00, (float)$osfAlloc->amount);

        // Check recalculated balances
        $this->tuitionFee->refresh();
        $this->osfFee->refresh();

        $this->assertEquals(4000.00, (float)$this->tuitionFee->amount_paid);
        $this->assertEquals(11000.00, (float)$this->tuitionFee->balance);

        $this->assertEquals(4500.00, (float)$this->osfFee->amount_paid);
        $this->assertEquals(6500.00, (float)$this->osfFee->balance);
    }

    public function test_payment_update_rejects_allocation_exceeding_capacity(): void
    {
        $payment = Payment::create([
            'student_id' => $this->student->id,
            'student_fee_id' => $this->tuitionFee->id,
            'amount' => 5000.00,
            'payment_date' => '2026-05-25',
            'payment_method' => 'cash',
            'or_number' => '9502',
            'status' => 'posted',
            'processed_by' => $this->admin->id,
        ]);

        PaymentAllocation::create([
            'payment_id' => $payment->id,
            'student_fee_id' => $this->tuitionFee->id,
            'amount' => 5000.00,
            'fee_category' => 'tuition',
        ]);

        $this->tuitionFee->recalculateFromAllocations();

        // Tuition Fee total amount is 15,000. Max capacity is 15,000. Trying to allocate 20,000 should be rejected!
        $response = $this->actingAs($this->admin)->put(route('admin.payments.update', $payment), [
            'amount' => 20000.00,
            'payment_date' => '2026-05-25',
            'payment_method' => 'cash',
            'or_number' => '9502',
            'allocations' => [
                $this->tuitionFee->id => 20000.00,
            ],
        ]);

        $response->assertSessionHasErrors('allocations.' . $this->tuitionFee->id);
    }
}
