<?php

namespace Tests\Feature\UX;

use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentRegistrationWizardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-03-31',
            'is_current' => true,
        ]);
    }

    public function test_admin_sees_wizard_stepper_and_draft_recovery_on_create_student_page()
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin_wizard@cca.edu.ph',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.students.create'));

        $response->assertStatus(200);
        $response->assertSee('wizard-stepper-container', false);
        $response->assertSee('wizard-progress-bar', false);
        $response->assertSee('draft-recovery-banner', false);
        $response->assertSee('btn-wizard-next', false);
        $response->assertSee('btn-wizard-prev', false);
        $response->assertSee('btn-submit-student', false);
    }

    public function test_admin_sees_topbar_user_profile_popover_and_website_link()
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin_topbar@cca.edu.ph',
            'name' => 'Super Admin Test',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('user-profile-btn', false);
        $response->assertSee('user-profile-dropdown', false);
        $response->assertSee('dropdown-logout-btn', false);
        $response->assertSee('Public Website', false);
    }

    public function test_student_form_can_be_submitted_successfully()
    {
        $admin = User::create([
            'name' => 'System Admin',
            'first_name' => 'System',
            'last_name' => 'Admin',
            'email' => 'admin_submit@cca.edu.ph',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $sy = SchoolYear::first();

        $response = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Alexander',
            'middle_name' => 'Cruz',
            'last_name' => 'Dela Torre',
            'student_number' => 'STU-2026-9999',
            'gender' => 'Male',
            'date_of_birth' => '2015-08-14',
            'grade_level' => 'Grade 4',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'full_payment',
            'school_year_id' => $sy->id,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('students', [
            'first_name' => 'Alexander',
            'last_name' => 'Dela Torre',
            'grade_level' => 'Grade 4',
        ]);
    }

    public function test_student_registration_creates_and_links_parent_record_when_guardian_supplied()
    {
        $admin = User::create([
            'name' => 'System Admin Parent Link',
            'first_name' => 'System',
            'last_name' => 'Admin',
            'email' => 'admin_parent_link@cca.edu.ph',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $sy = SchoolYear::first();

        $response = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Samantha',
            'last_name' => 'Mendoza',
            'student_number' => 'STU-2026-8888',
            'grade_level' => 'Grade 2',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
            'guardian_name' => 'Rowena Mendoza',
            'guardian_email' => 'rowena.mendoza@gmail.com',
            'guardian_phone' => '09198765432',
            'guardian_relationship' => 'Mother',
        ]);

        $response->assertSessionHasNoErrors();
        $student = Student::where('student_number', 'STU-2026-8888')->first();
        $this->assertNotNull($student);
        $this->assertCount(1, $student->parents);
        $this->assertEquals('rowena.mendoza@gmail.com', $student->parents->first()->email);
        $this->assertEquals('Rowena', $student->parents->first()->first_name);
        $this->assertEquals('Mother', $student->parents->first()->pivot->relationship);
    }

    public function test_import_page_renders_failures_and_alert_components()
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin_import_view@cca.edu.ph',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.students.import'));
        $response->assertOk();
        $response->assertSee('Select Roster Spreadsheet', false);
        $response->assertSee('Max 10MB', false);
    }
}
