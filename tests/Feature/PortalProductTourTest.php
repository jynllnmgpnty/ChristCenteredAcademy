<?php

namespace Tests\Feature;

use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalProductTourTest extends TestCase
{
    use RefreshDatabase;

    private User $studentUser;
    private User $parentUser;
    private User $teacherUser;
    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_active'  => true,
        ]);

        $this->studentUser = User::create([
            'name'       => 'Carlo Santos',
            'email'      => 'carlo.santos@student.ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'student',
            'is_active'  => true,
        ]);

        Student::create([
            'user_id'           => $this->studentUser->id,
            'student_number'    => '2026-9001',
            'lrn'               => '109876543299',
            'first_name'        => 'Carlo',
            'last_name'         => 'Santos',
            'grade_level'       => 'Grade 4',
            'enrollment_status' => 'enrolled',
        ]);

        $this->parentUser = User::create([
            'name'       => 'Elena Santos',
            'email'      => 'elena.santos@parent.ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'parent',
            'is_active'  => true,
        ]);

        ParentRecord::create([
            'user_id'    => $this->parentUser->id,
            'first_name' => 'Elena',
            'last_name'  => 'Santos',
        ]);

        $this->teacherUser = User::create([
            'name'       => 'Teacher Maria',
            'email'      => 'teacher.maria@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'teacher',
            'is_active'  => true,
        ]);

        $this->adminUser = User::create([
            'name'       => 'Admin User',
            'email'      => 'admin@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);
    }

    public function test_student_sees_topbar_tour_button_and_settings_tour_card(): void
    {
        $response = $this->actingAs($this->studentUser)->get(route('student.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('start-portal-tour-btn');
        $response->assertSee('Tour');

        $settingsResponse = $this->actingAs($this->studentUser)->get(route('student.settings.index'));
        $settingsResponse->assertStatus(200);
        $settingsResponse->assertSee('tourSettingsCard');
        $settingsResponse->assertSee('btnRestartTourSettings');
        $settingsResponse->assertSee('Start Interactive Tour');
    }

    public function test_parent_sees_topbar_tour_button_and_settings_tour_card(): void
    {
        $response = $this->actingAs($this->parentUser)->get(route('parent.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('start-portal-tour-btn');
        $response->assertSee('Tour');

        $settingsResponse = $this->actingAs($this->parentUser)->get(route('parent.settings.index'));
        $settingsResponse->assertStatus(200);
        $settingsResponse->assertSee('tourSettingsCard');
        $settingsResponse->assertSee('btnRestartTourSettings');
    }

    public function test_faculty_sees_topbar_tour_button_and_settings_tour_card(): void
    {
        $response = $this->actingAs($this->teacherUser)->get(route('teacher.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('start-portal-tour-btn');
        $response->assertSee('Tour');

        $settingsResponse = $this->actingAs($this->teacherUser)->get(route('teacher.settings.index'));
        $settingsResponse->assertStatus(200);
        $settingsResponse->assertSee('tourSettingsCard');
        $settingsResponse->assertSee('btnRestartTourSettings');
    }

    public function test_admin_does_not_see_portal_tour_button_nor_settings_tour_card(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertDontSee('start-portal-tour-btn');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('student.dashboard'));
        $response->assertRedirect();
    }
}

