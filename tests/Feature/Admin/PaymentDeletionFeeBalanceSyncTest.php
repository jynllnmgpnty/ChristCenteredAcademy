<?php

namespace Tests\Feature\Admin;

use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\Finance\FeeAssessmentManager;
use App\Services\Finance\PaymentPostingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentDeletionFeeBalanceSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_payment_automatically_restores_pupil_assessed_balances_based_on_fee_structures(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $tuitionFs = FeeStructure::create([
            'school_year_id' => $sy->id,
            'name'           => 'Tuition Fee - Grade 6',
            'grade_level'    => 'Grade 6',
            'amount'         => 19000.00,
            'fee_type'       => 'tuition',
            'is_active'      => true,
        ]);

        $osfFs = FeeStructure::create([
            'school_year_id' => $sy->id,
            'name'           => 'Other School Fees - Grade 6',
            'grade_level'    => 'Grade 6',
            'amount'         => 11900.00,
            'fee_type'       => 'osf',
            'is_active'      => true,
        ]);

        $user = User::factory()->create(['role' => 'student']);
        $student = Student::create([
            'user_id'           => $user->id,
            'student_number'    => 'SN-2026-001',
            'first_name'        => 'Test',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 6',
            'school_year_id'    => $sy->id,
            'enrollment_status' => 'enrolled',
        ]);

        // Assess fees
        $manager = app(FeeAssessmentManager::class);
        $manager->assessStudent($student, $sy->id);

        $this->assertEquals(2, $student->studentFees()->count());
        $tuitionFee = $student->studentFees()->where('fee_structure_id', $tuitionFs->id)->first();
        $this->assertEquals(19000.00, (float) $tuitionFee->balance);
        $this->assertEquals(0.00, (float) $tuitionFee->amount_paid);

        // Post payment
        $postingService = app(PaymentPostingService::class);
        $payment = $postingService->postPayment([
            'student_id'     => $student->id,
            'student_fee_id' => $tuitionFee->id,
            'amount'         => 5000.00,
            'payment_date'   => now()->toDateString(),
            'payment_method' => 'cash',
            'or_number'      => 'OR-TEST-001',
        ], $admin);

        $tuitionFee->refresh();
        $this->assertEquals(5000.00, (float) $tuitionFee->amount_paid);
        $this->assertEquals(14000.00, (float) $tuitionFee->balance);
        $this->assertEquals('partial', $tuitionFee->status);

        // Now delete payment
        $payment->delete();

        // Check that tuitionFee balance is restored to 19,000 based on fee structure
        $tuitionFee->refresh();
        $this->assertEquals(0.00, (float) $tuitionFee->amount_paid);
        $this->assertEquals(19000.00, (float) $tuitionFee->balance);
        $this->assertEquals('unpaid', $tuitionFee->status);
    }

    public function test_assessment_manager_recalculates_existing_fees_and_defaults_to_active_school_year(): void
    {
        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $fs = FeeStructure::create([
            'school_year_id' => $sy->id,
            'name'           => 'Tuition Fee - Grade 4',
            'grade_level'    => 'Grade 4',
            'amount'         => 19000.00,
            'fee_type'       => 'tuition',
            'is_active'      => true,
        ]);

        $pastSy = SchoolYear::create([
            'name'       => '2025-2026',
            'start_date' => '2025-08-01',
            'end_date'   => '2026-05-31',
            'is_current' => false,
        ]);

        $user2 = User::factory()->create(['role' => 'student']);
        // Student has legacy school_year_id = $pastSy->id
        $student = Student::create([
            'user_id'           => $user2->id,
            'student_number'    => 'SN-2026-002',
            'first_name'        => 'Legacy',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 4',
            'school_year_id'    => $pastSy->id,
            'enrollment_status' => 'enrolled',
        ]);

        $manager = app(FeeAssessmentManager::class);
        // assessStudent without explicit schoolYearId must use the active school year
        $manager->assessStudent($student);

        $this->assertEquals(1, $student->studentFees()->count());
        $fee = $student->studentFees()->first();
        $this->assertEquals(19000.00, (float) $fee->total_amount);
        $this->assertEquals(19000.00, (float) $fee->balance);
        $this->assertEquals(0.00, (float) $fee->amount_paid);
    }

    public function test_payment_create_scopes_to_active_school_year_and_renders_empty_state_guidance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $syCurrent = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);
        $syPast = SchoolYear::create([
            'name'       => '2025-2026',
            'start_date' => '2025-08-01',
            'end_date'   => '2026-05-31',
            'is_current' => false,
        ]);

        $u1 = User::factory()->create(['role' => 'student']);
        $currentStudent = Student::create([
            'user_id'           => $u1->id,
            'student_number'    => 'SN-CURR-001',
            'first_name'        => 'Current',
            'last_name'         => 'Pupil',
            'grade_level'       => 'Grade 6',
            'school_year_id'    => $syCurrent->id,
            'enrollment_status' => 'enrolled',
        ]);

        $u2 = User::factory()->create(['role' => 'student']);
        $pastStudent = Student::create([
            'user_id'           => $u2->id,
            'student_number'    => 'SN-PAST-002',
            'first_name'        => 'Past',
            'last_name'         => 'Pupil',
            'grade_level'       => 'Grade 6',
            'school_year_id'    => $syPast->id,
            'enrollment_status' => 'enrolled',
        ]);

        // Default request: should scope to active year (current student present, past student absent)
        $response = $this->actingAs($admin)->get(route('admin.payments.create'));
        $response->assertOk();
        $response->assertSee('Current Pupil');
        $response->assertDontSee('Past Pupil');

        // Can switch to past year via school_year_id query param
        $pastResponse = $this->actingAs($admin)->get(route('admin.payments.create', ['school_year_id' => $syPast->id]));
        $pastResponse->assertOk();
        $pastResponse->assertSee('Past Pupil');
        $pastResponse->assertDontSee('Current Pupil');

        // Empty state guidance & smart grade search present in JavaScript
        $response->assertSee('Select a Grade Level above or type to search pupil name');
        $response->assertSee('detectGradeFromQuery');
        $response->assertSee('sy_selector');
    }

    public function test_payment_create_strictly_excludes_archived_students_from_active_grade_roster(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $syActive = SchoolYear::firstOrCreate(
            ['name' => '2026-2027'],
            ['start_date' => '2026-06-01', 'end_date' => '2027-03-31', 'is_current' => true]
        );

        // 1. Active Grade 6 student
        $uActive = User::factory()->create(['role' => 'student']);
        $activeG6 = Student::create([
            'user_id'           => $uActive->id,
            'student_number'    => 'SN-ACT-G6',
            'first_name'        => 'ActiveG6',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 6',
            'school_year_id'    => $syActive->id,
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id'        => $activeG6->id,
            'school_year_id'    => $syActive->id,
            'grade_level'       => 'Grade 6',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'monthly',
        ]);

        // 2. Archived student (students.enrollment_status = 'archived')
        $uArchived = User::factory()->create(['role' => 'student']);
        $archivedG6 = Student::create([
            'user_id'           => $uArchived->id,
            'student_number'    => 'SN-ARC-G6',
            'first_name'        => 'ArchivedG6',
            'last_name'         => 'Pupil',
            'grade_level'       => 'Grade 6',
            'school_year_id'    => $syActive->id,
            'enrollment_status' => 'archived',
        ]);
        Enrollment::create([
            'student_id'        => $archivedG6->id,
            'school_year_id'    => $syActive->id,
            'grade_level'       => 'Grade 6',
            'enrollment_status' => 'archived',
            'payment_scheme'    => 'monthly',
        ]);

        // 3. Student with enrollment marked archived
        $uArchEnr = User::factory()->create(['role' => 'student']);
        $archEnrG6 = Student::create([
            'user_id'           => $uArchEnr->id,
            'student_number'    => 'SN-ARCENR-G6',
            'first_name'        => 'ArchEnrG6',
            'last_name'         => 'Pupil',
            'grade_level'       => 'Grade 6',
            'school_year_id'    => $syActive->id,
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id'        => $archEnrG6->id,
            'school_year_id'    => $syActive->id,
            'grade_level'       => 'Grade 6',
            'enrollment_status' => 'archived',
            'payment_scheme'    => 'monthly',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.payments.create'));
        $response->assertOk();
        $response->assertSee('ActiveG6 Learner');
        $response->assertDontSee('ArchivedG6 Pupil');
        $response->assertDontSee('ArchEnrG6 Pupil');
    }
}
