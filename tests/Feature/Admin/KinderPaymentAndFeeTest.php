<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\Finance\FeeAssessmentManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KinderPaymentAndFeeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $activeSy;
    private FeeAssessmentManager $feeAssessmentManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'       => 'Super Admin',
            'first_name' => 'Super',
            'last_name'  => 'Admin',
            'email'      => 'admin@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'admin',
            'admin_role' => 'super_admin',
            'is_active'  => true,
        ]);

        $this->activeSy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date'   => '2027-03-31',
            'is_current' => true,
        ]);

        $this->feeAssessmentManager = app(FeeAssessmentManager::class);
    }

    public function test_assess_student_bridges_kinder_and_kindergarten_fee_structures(): void
    {
        // Fee structures configured with "Kindergarten"
        $tuition = FeeStructure::create([
            'name'           => 'Tuition Fee - Kindergarten',
            'grade_level'    => 'Kindergarten',
            'school_year_id' => $this->activeSy->id,
            'amount'         => 15000.00,
            'fee_type'       => 'Tuition',
        ]);

        $osf = FeeStructure::create([
            'name'           => 'Other School Fees - Kindergarten',
            'grade_level'    => 'Kindergarten',
            'school_year_id' => $this->activeSy->id,
            'amount'         => 11000.00,
            'fee_type'       => 'OSF',
        ]);

        $activity = FeeStructure::create([
            'name'           => 'Activity Fee - Kindergarten',
            'grade_level'    => 'Kindergarten',
            'school_year_id' => $this->activeSy->id,
            'amount'         => 1900.00,
            'fee_type'       => 'Activity',
        ]);

        // Student created with "Kinder"
        $student = Student::create([
            'first_name'        => 'Amelia',
            'last_name'         => 'Villapando',
            'student_number'    => 'K-2026-001',
            'grade_level'       => 'Kinder',
            'school_year_id'    => $this->activeSy->id,
            'enrollment_status' => 'enrolled',
        ]);

        Enrollment::create([
            'student_id'        => $student->id,
            'school_year_id'    => $this->activeSy->id,
            'grade_level'       => 'Kinder',
            'enrollment_status' => 'enrolled',
        ]);

        $assessed = $this->feeAssessmentManager->assessStudent($student, $this->activeSy->id);

        $this->assertTrue($assessed['success']);
        $this->assertCount(3, $assessed['fees']);
        $this->assertEquals(27900.00, (float) StudentFee::where('student_id', $student->id)->sum('total_amount'));
        $this->assertDatabaseHas('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $tuition->id,
            'total_amount'     => 15000.00,
        ]);
        $this->assertDatabaseHas('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $osf->id,
            'total_amount'     => 11000.00,
        ]);
        $this->assertDatabaseHas('student_fees', [
            'student_id'       => $student->id,
            'fee_structure_id' => $activity->id,
            'total_amount'     => 1900.00,
        ]);
    }

    public function test_batch_assess_grade_level_works_with_either_kinder_or_kindergarten(): void
    {
        FeeStructure::create([
            'name'           => 'Tuition Fee - Kindergarten',
            'grade_level'    => 'Kindergarten',
            'school_year_id' => $this->activeSy->id,
            'amount'         => 15000.00,
            'fee_type'       => 'Tuition',
        ]);

        for ($i = 1; $i <= 3; $i++) {
            $s = Student::create([
                'first_name'        => "KinderPupil{$i}",
                'last_name'         => "Test",
                'student_number'    => "KP-00{$i}",
                'grade_level'       => 'Kinder',
                'school_year_id'    => $this->activeSy->id,
                'enrollment_status' => 'enrolled',
            ]);

            Enrollment::create([
                'student_id'        => $s->id,
                'school_year_id'    => $this->activeSy->id,
                'grade_level'       => 'Kinder',
                'enrollment_status' => 'enrolled',
            ]);
        }

        // Preview batch assessment passing 'Kinder'
        $preview = $this->feeAssessmentManager->batchAssessGradeLevel('Kinder', $this->activeSy->id, true);
        $this->assertEquals(3, $preview['students_count']);
        $this->assertEquals(1, $preview['fee_templates']);
        $this->assertEquals(45000.00, (float) $preview['estimated_total']);

        // Execute batch assessment passing 'Kindergarten'
        $result = $this->feeAssessmentManager->batchAssessGradeLevel('Kindergarten', $this->activeSy->id, false);
        $this->assertEquals(3, $result['students_assessed']);
        $this->assertEquals(3, $result['fees_created']);
        $this->assertEquals(3, StudentFee::count());
    }

    public function test_encode_payment_page_loads_and_auto_assesses_kinder_student(): void
    {
        FeeStructure::create([
            'name'           => 'Tuition Fee - Kindergarten',
            'grade_level'    => 'Kindergarten',
            'school_year_id' => $this->activeSy->id,
            'amount'         => 15000.00,
            'fee_type'       => 'Tuition',
        ]);

        $student = Student::create([
            'first_name'        => 'Baby',
            'last_name'         => 'Shark',
            'student_number'    => 'K-2026-999',
            'grade_level'       => 'Kinder',
            'school_year_id'    => $this->activeSy->id,
            'enrollment_status' => 'enrolled',
        ]);

        Enrollment::create([
            'student_id'        => $student->id,
            'school_year_id'    => $this->activeSy->id,
            'grade_level'       => 'Kinder',
            'enrollment_status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.payments.create'));

        $response->assertOk();
        $response->assertSee('Encode Payment Transaction');
        $response->assertSee('Baby Shark');

        // Check auto-assessment succeeded
        $this->assertDatabaseHas('student_fees', [
            'student_id'   => $student->id,
            'total_amount' => 15000.00,
        ]);
    }

    public function test_fee_management_index_filters_kinder_and_kindergarten(): void
    {
        FeeStructure::create([
            'name'           => 'Tuition Fee - Kindergarten',
            'grade_level'    => 'Kindergarten',
            'school_year_id' => $this->activeSy->id,
            'amount'         => 15000.00,
            'fee_type'       => 'Tuition',
        ]);

        FeeStructure::create([
            'name'           => 'Tuition Fee - Grade 1',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->activeSy->id,
            'amount'         => 16000.00,
            'fee_type'       => 'Tuition',
        ]);

        // Filter by 'Kinder'
        $responseKinder = $this->actingAs($this->admin)->get(route('admin.fees.index', ['grade_level' => 'Kinder']));
        $responseKinder->assertOk();
        $responseKinder->assertSee('Tuition Fee - Kindergarten');
        $responseKinder->assertDontSee('Tuition Fee - Grade 1');

        // Filter by 'Kindergarten'
        $responseKg = $this->actingAs($this->admin)->get(route('admin.fees.index', ['grade_level' => 'Kindergarten']));
        $responseKg->assertOk();
        $responseKg->assertSee('Tuition Fee - Kindergarten');
        $responseKg->assertDontSee('Tuition Fee - Grade 1');
    }

    public function test_payment_index_filters_kinder_transactions(): void
    {
        $fee = FeeStructure::create([
            'name'           => 'Tuition Fee - Kindergarten',
            'grade_level'    => 'Kindergarten',
            'school_year_id' => $this->activeSy->id,
            'amount'         => 15000.00,
            'fee_type'       => 'Tuition',
        ]);

        $student = Student::create([
            'first_name'        => 'Little',
            'last_name'         => 'Star',
            'student_number'    => 'K-2026-777',
            'grade_level'       => 'Kinder',
            'school_year_id'    => $this->activeSy->id,
            'enrollment_status' => 'enrolled',
        ]);

        $studentFee = StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $fee->id,
            'school_year_id'   => $this->activeSy->id,
            'total_amount'     => 15000.00,
            'amount_paid'      => 5000.00,
            'balance'          => 10000.00,
            'status'           => 'partial',
        ]);

        $payment = Payment::create([
            'student_id'     => $student->id,
            'student_fee_id' => $studentFee->id,
            'amount'         => 5000.00,
            'payment_date'   => now()->toDateString(),
            'payment_method' => 'cash',
            'status'         => Payment::STATUS_POSTED,
            'or_number'      => 'OR-2026-0001',
        ]);

        // Filter by 'Kinder'
        $response = $this->actingAs($this->admin)->get(route('admin.payments.index', ['grade_level' => 'Kinder']));
        $response->assertOk();
        $response->assertSee('Little Star');
        $response->assertSee('OR-2026-0001');

        // Filter by 'Kindergarten'
        $responseKg = $this->actingAs($this->admin)->get(route('admin.payments.index', ['grade_level' => 'Kindergarten']));
        $responseKg->assertOk();
        $responseKg->assertSee('Little Star');
        $responseKg->assertSee('OR-2026-0001');
    }
}
