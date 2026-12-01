<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DescriptiveAnalyticsEnrollmentPipelineTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $activeSy;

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
    }

    public function test_descriptive_analytics_pipeline_heals_pending_and_renders_enrolled_donut_metrics(): void
    {
        // 3 registered students with credentials_sent_at (portal activated)
        for ($i = 1; $i <= 3; $i++) {
            $student = Student::create([
                'first_name'          => "Activated",
                'last_name'           => "Learner {$i}",
                'student_number'      => "2026-A00{$i}",
                'grade_level'         => 'Grade 1',
                'school_year_id'      => $this->activeSy->id,
                'enrollment_status'   => 'enrolled',
                'credentials_sent_at' => now(),
            ]);

            Enrollment::create([
                'student_id'        => $student->id,
                'school_year_id'    => $this->activeSy->id,
                'grade_level'       => 'Grade 1',
                'enrollment_status' => 'enrolled',
            ]);
        }

        // 7 registered students from legacy state with enrollment_status = 'pending' and no credentials
        for ($i = 4; $i <= 10; $i++) {
            $student = Student::create([
                'first_name'          => "PendingLogin",
                'last_name'           => "Learner {$i}",
                'student_number'      => "2026-P00{$i}",
                'grade_level'         => 'Grade 2',
                'school_year_id'      => $this->activeSy->id,
                'enrollment_status'   => 'pending',
                'credentials_sent_at' => null,
            ]);

            Enrollment::create([
                'student_id'        => $student->id,
                'school_year_id'    => $this->activeSy->id,
                'grade_level'       => 'Grade 2',
                'enrollment_status' => 'pending',
            ]);
        }

        $response = $this->actingAs($this->admin)->get(route('admin.analytics.index'));

        $response->assertOk();
        $response->assertViewHas('totalRegistered', 10);
        $response->assertViewHas('enrolled', 10);
        $response->assertViewHas('pending', 0);
        $response->assertViewHas('dropped', 0);
        $response->assertViewHas('transferred', 0);
        $response->assertViewHas('portalActivatedCount', 3);
        $response->assertViewHas('portalAdoptionRate', 30.0);

        // Verify the database records were permanently healed to enrolled
        $this->assertEquals(0, Enrollment::where('enrollment_status', 'pending')->count());
        $this->assertEquals(10, Enrollment::where('enrollment_status', 'enrolled')->count());
        $this->assertEquals(0, Student::where('enrollment_status', 'pending')->count());
        $this->assertEquals(10, Student::where('enrollment_status', 'enrolled')->count());

        // Verify view content contains updated donut chart variables
        $response->assertSee('regCount = 10', false);
        $response->assertSee('enrCount = 10', false);
        $response->assertSee('pendCount = 0', false);
        $response->assertSee('transCount = 0', false);
    }
}
