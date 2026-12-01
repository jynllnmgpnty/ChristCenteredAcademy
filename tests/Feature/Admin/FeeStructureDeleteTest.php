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

class FeeStructureDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $schoolYear;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Finance Admin',
            'first_name' => 'Finance',
            'last_name' => 'Admin',
            'email' => 'finance.admin@test.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->schoolYear = SchoolYear::create([
            'name' => 'S.Y. 2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-03-31',
            'is_current' => true,
        ]);

        $studentUser = User::create([
            'name' => 'Learner Doe',
            'first_name' => 'Learner',
            'last_name' => 'Doe',
            'email' => 'learner.doe@test.com',
            'role' => 'student',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->student = Student::create([
            'user_id' => $studentUser->id,
            'student_number' => 'SN-FEE-001',
            'lrn' => '112233445566',
            'first_name' => 'Learner',
            'last_name' => 'Doe',
            'grade_level' => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);
    }

    public function test_can_permanently_delete_fee_structure_with_no_student_fees(): void
    {
        $fee = FeeStructure::create([
            'name' => 'Graduation Ball Fee',
            'grade_level' => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount' => 1500,
            'fee_type' => 'other',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.fees.destroy', $fee));

        $response->assertRedirect(route('admin.fees.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('fee_structures', ['id' => $fee->id]);
    }

    public function test_can_permanently_delete_fee_structure_with_unpaid_student_fees(): void
    {
        $fee = FeeStructure::create([
            'name' => 'Robotics Kit Fee',
            'grade_level' => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount' => 2500,
            'fee_type' => 'osf',
            'is_active' => true,
        ]);

        $studentFee = StudentFee::create([
            'student_id' => $this->student->id,
            'fee_structure_id' => $fee->id,
            'school_year_id' => $this->schoolYear->id,
            'total_amount' => 2500,
            'amount_paid' => 0,
            'balance' => 2500,
            'status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.fees.destroy', $fee));

        $response->assertRedirect(route('admin.fees.index'));
        $response->assertSessionHas('success');

        // Verify both the fee structure and the uncollected student fee were deleted
        $this->assertDatabaseMissing('fee_structures', ['id' => $fee->id]);
        $this->assertDatabaseMissing('student_fees', ['id' => $studentFee->id]);
    }

    public function test_safely_archives_fee_structure_if_student_payments_exist(): void
    {
        $fee = FeeStructure::create([
            'name' => 'Tuition Fee Regular',
            'grade_level' => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount' => 20000,
            'fee_type' => 'tuition',
            'is_active' => true,
        ]);

        $studentFee = StudentFee::create([
            'student_id' => $this->student->id,
            'fee_structure_id' => $fee->id,
            'school_year_id' => $this->schoolYear->id,
            'total_amount' => 20000,
            'amount_paid' => 5000,
            'balance' => 15000,
            'status' => 'partial',
        ]);

        $payment = Payment::create([
            'student_id' => $this->student->id,
            'student_fee_id' => $studentFee->id,
            'amount' => 5000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'or_number' => 'OR-TEST-001',
            'status' => 'posted',
            'processed_by' => $this->admin->id,
        ]);

        PaymentAllocation::create([
            'payment_id' => $payment->id,
            'student_fee_id' => $studentFee->id,
            'amount' => 5000,
            'fee_category' => 'tuition',
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.fees.destroy', $fee));

        $response->assertRedirect(route('admin.fees.index'));
        $response->assertSessionHas('warning');

        // Verify fee structure was NOT permanently deleted, but archived
        $this->assertDatabaseHas('fee_structures', [
            'id' => $fee->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('student_fees', ['id' => $studentFee->id]);

        $fee->refresh();
        $this->assertTrue($fee->isRetired());
    }

    public function test_index_view_filters_out_retired_fees_by_default_and_supports_restore(): void
    {
        $activeFee = FeeStructure::create([
            'name' => 'Active Music Fee',
            'grade_level' => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount' => 1200,
            'fee_type' => 'other',
            'is_active' => true,
        ]);

        $retiredFee = FeeStructure::create([
            'name' => 'Archived Legacy Fee',
            'grade_level' => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount' => 800,
            'fee_type' => 'other',
            'is_active' => false,
            'retired_at' => now(),
        ]);

        // Default: Active fees only
        $response = $this->actingAs($this->admin)
            ->get(route('admin.fees.index'));

        $response->assertStatus(200);
        $response->assertSee('Active Music Fee');
        $response->assertDontSee('Archived Legacy Fee');

        // Filter: Archived fees
        $responseArchived = $this->actingAs($this->admin)
            ->get(route('admin.fees.index', ['status' => 'archived']));

        $responseArchived->assertStatus(200);
        $responseArchived->assertSee('Archived Legacy Fee');
        $responseArchived->assertDontSee('Active Music Fee');

        // Test Restore action
        $restoreResponse = $this->actingAs($this->admin)
            ->patch(route('admin.fees.restore', $retiredFee));

        $restoreResponse->assertRedirect(route('admin.fees.index'));
        $restoreResponse->assertSessionHas('success');

        $retiredFee->refresh();
        $this->assertFalse($retiredFee->isRetired());
        $this->assertTrue($retiredFee->is_active);
    }
}
