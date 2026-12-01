<?php

namespace Tests\Feature\Admin;

use Tests\TestCase;
use App\Models\User;
use App\Models\Student;
use App\Models\SchoolYear;
use App\Models\FeeStructure;
use App\Models\StudentFee;
use App\Services\Billing\FeeAssessmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class FeeAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name'       => 'Finance Admin',
            'first_name' => 'Finance',
            'last_name'  => 'Admin',
            'email'      => 'finance@ccalipacity.edu.ph',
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
            'name'           => 'Grade 7 Annual Tuition',
            'grade_level'    => 'Grade 7',
            'school_year_id' => $sy->id,
            'amount'         => 25000.00,
            'fee_type'       => 'Tuition',
        ]);

        $misc = FeeStructure::create([
            'name'           => 'Grade 7 OSF',
            'grade_level'    => 'Grade 7',
            'school_year_id' => $sy->id,
            'amount'         => 3500.00,
            'fee_type'       => 'OSF',
        ]);

        return [$sy, $tuition, $misc];
    }

    public function test_fee_assessment_service_assesses_student_matching_grade_level(): void
    {
        [$sy, $tuition, $misc] = $this->setupAcademicData();

        $student = Student::create([
            'student_number'    => 'STU-FEE-001',
            'first_name'        => 'Juan',
            'last_name'         => 'Dela Cruz',
            'grade_level'       => 'Grade 7',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        $service = app(FeeAssessmentService::class);
        $result = $service->assessStudent($student);

        $this->assertTrue($result['success']);
        $this->assertEquals(2, $result['created']);

        $this->assertDatabaseHas('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $tuition->id,
            'total_amount'     => 25000.00,
            'balance'          => 25000.00,
            'status'           => 'unpaid',
        ]);

        $this->assertDatabaseHas('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $misc->id,
            'total_amount'     => 3500.00,
            'balance'          => 3500.00,
            'status'           => 'unpaid',
        ]);

        // Second run should NOT duplicate fees
        $repeatResult = $service->assessStudent($student);
        $this->assertEquals(0, $repeatResult['created']);
        $this->assertEquals(2, StudentFee::where('student_id', $student->id)->count());
    }

    public function test_approving_enrollment_automatically_assesses_fees(): void
    {
        $admin = $this->createAdmin();
        [$sy, $tuition, $misc] = $this->setupAcademicData();

        $student = Student::create([
            'student_number'    => 'STU-APPROVE-01',
            'first_name'        => 'Maria',
            'last_name'         => 'Clara',
            'grade_level'       => 'Grade 7',
            'enrollment_status' => 'pending',
            'school_year_id'    => $sy->id,
        ]);

        $this->assertEquals(0, StudentFee::where('student_id', $student->id)->count());

        $response = $this->actingAs($admin)->patch(route('admin.registration.approve', $student->id));
        $response->assertRedirect();

        $student->refresh();
        $this->assertEquals('enrolled', $student->enrollment_status);

        // Verify fees were automatically assessed
        $this->assertEquals(2, StudentFee::where('student_id', $student->id)->count());
        $this->assertEquals(28500.00, StudentFee::where('student_id', $student->id)->sum('balance'));
    }

    public function test_batch_assess_grade_level_assesses_all_students_in_level(): void
    {
        $admin = $this->createAdmin();
        [$sy, $tuition, $misc] = $this->setupAcademicData();

        $s1 = Student::create([
            'student_number'    => 'STU-BATCH-01',
            'first_name'        => 'Student',
            'last_name'         => 'One',
            'grade_level'       => 'Grade 7',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        $s2 = Student::create([
            'student_number'    => 'STU-BATCH-02',
            'first_name'        => 'Student',
            'last_name'         => 'Two',
            'grade_level'       => 'Grade 7',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.fees.batchAssess'), [
            'grade_level'    => 'Grade 7',
            'school_year_id' => $sy->id,
        ]);

        $response->assertRedirect(route('admin.fees.index'));
        $this->assertEquals(2, StudentFee::where('student_id', $s1->id)->count());
        $this->assertEquals(2, StudentFee::where('student_id', $s2->id)->count());
    }

    public function test_cashier_payment_create_displays_assessed_student(): void
    {
        $admin = $this->createAdmin();
        [$sy, $tuition, $misc] = $this->setupAcademicData();

        $student = Student::create([
            'student_number'    => 'STU-CASHIER-01',
            'first_name'        => 'Pedro',
            'last_name'         => 'Penduko',
            'grade_level'       => 'Grade 7',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        // Auto-assesses student on cashier load
        $response = $this->actingAs($admin)->get(route('admin.payments.create', ['student_id' => $student->id]));
        $response->assertStatus(200);
        $response->assertSee('Pedro Penduko');
        $response->assertSee('Grade 7 Annual Tuition');
    }
}
