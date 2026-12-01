<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\Finance\FeeAssessmentManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentGradeChangeFeeSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $schoolYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'       => 'Registrar Admin',
            'first_name' => 'Registrar',
            'last_name'  => 'Admin',
            'email'      => 'registrar.grade.sync@test.com',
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
    }

    public function test_updating_student_from_grade_1_to_grade_6_removes_stale_grade_1_fees_and_keeps_universal_fees(): void
    {
        $g1Tuition = FeeStructure::create([
            'name'           => 'Tuition Fee - Grade 1',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 18000.00,
            'fee_type'       => 'tuition',
            'is_active'      => true,
        ]);
        $g1Osf = FeeStructure::create([
            'name'           => 'OSF - Grade 1',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 5000.00,
            'fee_type'       => 'osf',
            'is_active'      => true,
        ]);

        $g6Tuition = FeeStructure::create([
            'name'           => 'Tuition Fee - Grade 6',
            'grade_level'    => 'Grade 6',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 22000.00,
            'fee_type'       => 'tuition',
            'is_active'      => true,
        ]);
        $g6Osf = FeeStructure::create([
            'name'           => 'OSF - Grade 6',
            'grade_level'    => 'Grade 6',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 6500.00,
            'fee_type'       => 'osf',
            'is_active'      => true,
        ]);

        $universalFee = FeeStructure::create([
            'name'           => 'ID & Insurance Fee',
            'grade_level'    => 'All Levels',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 600.00,
            'fee_type'       => 'other',
            'is_active'      => true,
        ]);

        $studentUser = User::create([
            'name'              => 'Juan Dela Cruz',
            'first_name'        => 'Juan',
            'last_name'         => 'Dela Cruz',
            'student_id_number' => '26-001',
            'email'             => 'juan.sync@test.com',
            'role'              => 'student',
            'password'          => bcrypt('password'),
            'is_active'         => true,
        ]);

        $student = Student::create([
            'user_id'           => $studentUser->id,
            'student_number'    => '26-001',
            'lrn'               => '400000000001',
            'first_name'        => 'Juan',
            'last_name'         => 'Dela Cruz',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        Enrollment::create([
            'student_id'        => $student->id,
            'school_year_id'    => $this->schoolYear->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        app(FeeAssessmentManager::class)->assessStudent($student, $this->schoolYear->id);

        $this->assertDatabaseHas('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $g1Tuition->id,
        ]);
        $this->assertDatabaseHas('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $g1Osf->id,
        ]);

        // Admin changes student grade from Grade 1 -> Grade 6
        $response = $this->actingAs($this->admin)->put(route('admin.students.update', $student), [
            'first_name'     => 'Juan',
            'last_name'      => 'Dela Cruz',
            'student_number' => '26-001',
            'lrn'            => '400000000001',
            'grade_level'    => 'Grade 6',
            'school_year_id' => $this->schoolYear->id,
            'payment_scheme' => 'installment',
        ]);

        $response->assertRedirect(route('admin.students.show', $student));

        // Previous Grade 1 unpaid fees must be gone
        $this->assertDatabaseMissing('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $g1Tuition->id,
        ]);
        $this->assertDatabaseMissing('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $g1Osf->id,
        ]);

        // Grade 6 and universal fees must be present
        $this->assertDatabaseHas('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $g6Tuition->id,
            'total_amount'     => 22000.00,
        ]);
        $this->assertDatabaseHas('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $g6Osf->id,
            'total_amount'     => 6500.00,
        ]);
        $this->assertDatabaseHas('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $universalFee->id,
        ]);
    }

    public function test_changing_to_grade_with_no_fee_structures_still_removes_stale_unpaid_fees(): void
    {
        $g1Tuition = FeeStructure::create([
            'name'           => 'Tuition Fee - Grade 1',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 18000.00,
            'fee_type'       => 'tuition',
            'is_active'      => true,
        ]);

        $student = Student::create([
            'student_number'    => '26-002',
            'first_name'        => 'Maria',
            'last_name'         => 'Santos',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);

        Enrollment::create([
            'student_id'        => $student->id,
            'school_year_id'    => $this->schoolYear->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);

        app(FeeAssessmentManager::class)->assessStudent($student, $this->schoolYear->id);
        $this->assertCount(1, StudentFee::where('student_id', $student->id)->get());

        $response = $this->actingAs($this->admin)->put(route('admin.students.update', $student), [
            'first_name'     => 'Maria',
            'last_name'      => 'Santos',
            'student_number' => '26-002',
            'grade_level'    => 'Grade 5',
            'school_year_id' => $this->schoolYear->id,
            'payment_scheme' => 'full_payment',
        ]);

        $response->assertRedirect(route('admin.students.show', $student));
        $this->assertDatabaseMissing('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $g1Tuition->id,
        ]);
    }

    public function test_grade_change_preserves_previous_grade_fee_with_payment_allocation_and_removes_unpaid_ones(): void
    {
        $g1Tuition = FeeStructure::create([
            'name'           => 'Tuition Fee - Grade 1',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 18000.00,
            'fee_type'       => 'tuition',
            'is_active'      => true,
        ]);
        $g1Osf = FeeStructure::create([
            'name'           => 'OSF - Grade 1',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 5000.00,
            'fee_type'       => 'osf',
            'is_active'      => true,
        ]);
        $g6Tuition = FeeStructure::create([
            'name'           => 'Tuition Fee - Grade 6',
            'grade_level'    => 'Grade 6',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 22000.00,
            'fee_type'       => 'tuition',
            'is_active'      => true,
        ]);

        $student = Student::create([
            'student_number'    => '26-003',
            'first_name'        => 'Pedro',
            'last_name'         => 'Reyes',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        Enrollment::create([
            'student_id'        => $student->id,
            'school_year_id'    => $this->schoolYear->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        app(FeeAssessmentManager::class)->assessStudent($student, $this->schoolYear->id);

        $paidG1Tuition = StudentFee::where('student_id', $student->id)
            ->where('fee_structure_id', $g1Tuition->id)
            ->firstOrFail();

        $payment = Payment::create([
            'student_id'     => $student->id,
            'student_fee_id' => $paidG1Tuition->id,
            'amount'         => 2000.00,
            'payment_date'   => now()->toDateString(),
            'payment_method' => 'cash',
            'or_number'      => 'OR-SYNC-1001',
            'status'         => 'posted',
        ]);

        PaymentAllocation::create([
            'payment_id'     => $payment->id,
            'student_fee_id' => $paidG1Tuition->id,
            'amount'         => 2000.00,
            'fee_category'   => 'tuition',
        ]);
        $paidG1Tuition->recalculateFromAllocations();

        $response = $this->actingAs($this->admin)->put(route('admin.students.update', $student), [
            'first_name'     => 'Pedro',
            'last_name'      => 'Reyes',
            'student_number' => '26-003',
            'grade_level'    => 'Grade 6',
            'school_year_id' => $this->schoolYear->id,
            'payment_scheme' => 'installment',
        ]);

        $response->assertRedirect(route('admin.students.show', $student));

        // Unpaid Grade 1 OSF removed
        $this->assertDatabaseMissing('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $g1Osf->id,
        ]);
        // Paid Grade 1 Tuition preserved (restrictOnDelete + audit integrity)
        $this->assertDatabaseHas('student_fees', [
            'id' => $paidG1Tuition->id,
        ]);
        // New Grade 6 Tuition assessed
        $this->assertDatabaseHas('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $g6Tuition->id,
        ]);
    }

    public function test_kinder_alias_does_not_prune_fees_on_kinder_to_kindergarten_update(): void
    {
        $kinderTuition = FeeStructure::create([
            'name'           => 'Tuition Fee - Kinder',
            'grade_level'    => 'Kinder',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 15000.00,
            'fee_type'       => 'tuition',
            'is_active'      => true,
        ]);

        $student = Student::create([
            'student_number'    => '26-004',
            'first_name'        => 'Ana',
            'last_name'         => 'Luna',
            'grade_level'       => 'Kinder',
            'school_year_id'    => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        Enrollment::create([
            'student_id'        => $student->id,
            'school_year_id'    => $this->schoolYear->id,
            'grade_level'       => 'Kinder',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        app(FeeAssessmentManager::class)->assessStudent($student, $this->schoolYear->id);
        $feeBefore = StudentFee::where('student_id', $student->id)
            ->where('fee_structure_id', $kinderTuition->id)
            ->firstOrFail();

        $this->actingAs($this->admin)->put(route('admin.students.update', $student), [
            'first_name'     => 'Ana',
            'last_name'      => 'Luna',
            'student_number' => '26-004',
            'grade_level'    => 'Kindergarten',
            'school_year_id' => $this->schoolYear->id,
            'payment_scheme' => 'installment',
        ])->assertRedirect(route('admin.students.show', $student));

        $this->assertDatabaseHas('student_fees', [
            'id' => $feeBefore->id,
        ]);
    }
}

