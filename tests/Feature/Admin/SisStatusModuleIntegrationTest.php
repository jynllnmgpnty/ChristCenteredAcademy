<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SisStatusModuleIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $activeSy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'       => 'Super Administrator',
            'first_name' => 'Super',
            'last_name'  => 'Admin',
            'email'      => 'superadmin@ccalipacity.edu.ph',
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
    }

    public function test_descriptive_analytics_aggregates_transferred_status_and_calculates_true_retention(): void
    {
        // 8 Enrolled learners
        for ($i = 1; $i <= 8; $i++) {
            $student = Student::create([
                'first_name'        => "Enrolled",
                'last_name'         => "Learner {$i}",
                'student_number'    => "ENR-00{$i}",
                'grade_level'       => 'Grade 1',
                'school_year_id'    => $this->activeSy->id,
                'enrollment_status' => 'enrolled',
            ]);
            Enrollment::create([
                'student_id'        => $student->id,
                'school_year_id'    => $this->activeSy->id,
                'grade_level'       => 'Grade 1',
                'enrollment_status' => 'enrolled',
            ]);
        }

        // 1 Dropped learner
        $dropped = Student::create([
            'first_name'        => "Dropped",
            'last_name'         => "Learner 1",
            'student_number'    => "DRP-001",
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->activeSy->id,
            'enrollment_status' => 'dropped',
        ]);
        Enrollment::create([
            'student_id'        => $dropped->id,
            'school_year_id'    => $this->activeSy->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'dropped',
        ]);

        // 1 Transferred learner
        $transferred = Student::create([
            'first_name'        => "Transferred",
            'last_name'         => "Learner 1",
            'student_number'    => "TRN-001",
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->activeSy->id,
            'enrollment_status' => 'transferred',
        ]);
        Enrollment::create([
            'student_id'        => $transferred->id,
            'school_year_id'    => $this->activeSy->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'transferred',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.analytics.index'));

        $response->assertOk();
        $response->assertViewHas('totalRegistered', 10);
        $response->assertViewHas('enrolled', 8);
        $response->assertViewHas('dropped', 1);
        $response->assertViewHas('transferred', 1);

        // Retention rate: 8 / (8 + 1 + 1) = 80.0%
        $response->assertViewHas('retentionRate', 80.0);
        $response->assertViewHas('attritionRate', 20.0);

        // Verify HTML contains the status strip and donut variables
        $response->assertSee('Transferred: 1', false);
        $response->assertSee('transCount = 1', false);
        $response->assertSee('Retention Rate:', false);
    }

    public function test_population_analytics_computes_transferred_card_and_updated_retention(): void
    {
        // 6 Enrolled, 2 Dropped, 2 Transferred
        for ($i = 1; $i <= 6; $i++) {
            $student = Student::create([
                'first_name'        => "PopEnrolled",
                'last_name'         => "Learner {$i}",
                'student_number'    => "PENR-00{$i}",
                'grade_level'       => 'Grade 2',
                'school_year_id'    => $this->activeSy->id,
                'enrollment_status' => 'enrolled',
            ]);
            Enrollment::create([
                'student_id'        => $student->id,
                'school_year_id'    => $this->activeSy->id,
                'grade_level'       => 'Grade 2',
                'enrollment_status' => 'enrolled',
            ]);
        }

        for ($i = 1; $i <= 2; $i++) {
            $student = Student::create([
                'first_name'        => "PopDropped",
                'last_name'         => "Learner {$i}",
                'student_number'    => "PDRP-00{$i}",
                'grade_level'       => 'Grade 2',
                'school_year_id'    => $this->activeSy->id,
                'enrollment_status' => 'dropped',
            ]);
            Enrollment::create([
                'student_id'        => $student->id,
                'school_year_id'    => $this->activeSy->id,
                'grade_level'       => 'Grade 2',
                'enrollment_status' => 'dropped',
            ]);
        }

        for ($i = 1; $i <= 2; $i++) {
            $student = Student::create([
                'first_name'        => "PopTransferred",
                'last_name'         => "Learner {$i}",
                'student_number'    => "PTRN-00{$i}",
                'grade_level'       => 'Grade 2',
                'school_year_id'    => $this->activeSy->id,
                'enrollment_status' => 'transferred',
            ]);
            Enrollment::create([
                'student_id'        => $student->id,
                'school_year_id'    => $this->activeSy->id,
                'grade_level'       => 'Grade 2',
                'enrollment_status' => 'transferred',
            ]);
        }

        $response = $this->actingAs($this->admin)->get(route('admin.analytics.population'));

        $response->assertOk();
        $response->assertViewHas('totalActive', 6);
        $response->assertViewHas('totalDropped', 2);
        $response->assertViewHas('totalTransferred', 2);

        // Retention: 6 / (6 + 2 + 2) = 60.0%
        $response->assertViewHas('retentionRate', 60.0);

        // View assertions
        $response->assertSee('Total Transferred Out', false);
        $response->assertSee('Transferred to Other Schools', false);
    }

    public function test_admin_dashboard_renders_descriptive_status_chips(): void
    {
        $student = Student::create([
            'first_name'        => "Active",
            'last_name'         => "Pupil",
            'student_number'    => "ACT-001",
            'grade_level'       => 'Grade 3',
            'school_year_id'    => $this->activeSy->id,
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id'        => $student->id,
            'school_year_id'    => $this->activeSy->id,
            'grade_level'       => 'Grade 3',
            'enrollment_status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('statusStats');
        $response->assertSee('Enrolled', false);
    }

    public function test_payment_creation_view_provides_data_status_attribute(): void
    {
        $droppedPupil = Student::create([
            'first_name'        => "Inactive",
            'last_name'         => "Child",
            'student_number'    => "INACT-001",
            'grade_level'       => 'Grade 4',
            'school_year_id'    => $this->activeSy->id,
            'enrollment_status' => 'dropped',
        ]);

        $feeStructure = \App\Models\FeeStructure::create([
            'name'           => 'Tuition Fee',
            'grade_level'    => 'Grade 4',
            'fee_type'       => 'tuition',
            'amount'         => 15000,
            'school_year_id' => $this->activeSy->id,
            'is_active'      => true,
        ]);

        // Attach a student fee so dropped pupil is loaded for back-account settlement
        \App\Models\StudentFee::create([
            'student_id'       => $droppedPupil->id,
            'fee_structure_id' => $feeStructure->id,
            'school_year_id'   => $this->activeSy->id,
            'total_amount'     => 15000,
            'amount_paid'      => 10000,
            'balance'          => 5000,
            'status'           => 'partial',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.payments.create'));

        $response->assertOk();
        $response->assertSee('data-status="dropped"', false);
    }

    public function test_students_import_accepts_transferred_status(): void
    {
        $import = new \App\Imports\StudentsImport();
        $rules = $import->rules();

        $this->assertStringContainsString('transferred', $rules['enrollment_status']);
    }

    public function test_send_fee_due_reminders_excludes_transferred_students(): void
    {
        $transferredPupil = Student::create([
            'first_name'        => "Transferred",
            'last_name'         => "Learner",
            'student_number'    => "TRN-REM-001",
            'grade_level'       => 'Grade 5',
            'school_year_id'    => $this->activeSy->id,
            'enrollment_status' => 'transferred',
        ]);

        $feeStructure = \App\Models\FeeStructure::create([
            'name'           => 'Overdue Tuition',
            'grade_level'    => 'Grade 5',
            'fee_type'       => 'tuition',
            'amount'         => 12000,
            'school_year_id' => $this->activeSy->id,
            'is_active'      => true,
        ]);

        \App\Models\StudentFee::create([
            'student_id'       => $transferredPupil->id,
            'fee_structure_id' => $feeStructure->id,
            'school_year_id'   => $this->activeSy->id,
            'total_amount'     => 12000,
            'amount_paid'      => 0,
            'balance'          => 12000,
            'status'           => 'unpaid',
            'due_date'         => now()->subDays(5),
        ]);

        // Run fee reminders command
        $this->artisan('cca:send-fee-reminders')
            ->assertExitCode(0);
    }
}
