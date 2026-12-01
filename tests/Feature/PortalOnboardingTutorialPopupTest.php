<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalOnboardingTutorialPopupTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_parent_faculty_and_admin_users_see_role_specific_tutorial_popups(): void
    {
        $student = User::create([
            'name' => 'New Student',
            'email' => 'new-student@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'is_active' => true,
        ]);

        $parent = User::create([
            'name' => 'New Parent',
            'email' => 'new-parent@example.com',
            'password' => Hash::make('password123'),
            'role' => 'parent',
            'is_active' => true,
        ]);

        $teacher = User::create([
            'name' => 'New Teacher',
            'email' => 'new-teacher@example.com',
            'password' => Hash::make('password123'),
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $admin = User::create([
            'name' => 'New Admin',
            'email' => 'new-admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        $this->actingAs($student)->get(route('student.settings.index'))
            ->assertOk()
            ->assertSee('ccaPortalTutorialOverlay', false)
            ->assertSee('images/student_pop_up_tutorial.jpg', false)
            ->assertSee('Quick Tutorial', false);

        $this->flushSession();

        $this->actingAs($parent)->get(route('parent.settings.index'))
            ->assertOk()
            ->assertSee('ccaPortalTutorialOverlay', false)
            ->assertSee('images/parents_pop_up_tutorial.jpg', false);

        $this->flushSession();

        $this->actingAs($teacher)->get(route('teacher.settings.index'))
            ->assertOk()
            ->assertSee('ccaPortalTutorialOverlay', false)
            ->assertSee('images/faculty_pop_up_tutorial.jpg', false);

        $this->flushSession();

        $this->actingAs($admin)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('ccaPortalTutorialOverlay', false)
            ->assertSee('images/admin_pop_up_tutorial.jpg', false);
    }

    public function test_tutorial_popup_shows_once_per_login_and_closing_hides_it_across_other_pages(): void
    {
        $student = User::create([
            'name' => 'Session Student',
            'email' => 'session-student@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'is_active' => true,
        ]);

        // Shows on first page load
        $this->actingAs($student)->get(route('student.settings.index'))
            ->assertOk()
            ->assertSee('ccaPortalTutorialOverlay', false);

        // Closing without permanent checkbox suppresses popup for other pages in the same session
        $this->actingAs($student)
            ->postJson(route('portal.onboarding.dismiss'), ['permanent' => false])
            ->assertOk()
            ->assertJson(['ok' => true, 'permanent' => false]);

        $student->refresh();
        $this->assertNull($student->onboarding_dismissed_at);

        // Other pages in same session do NOT show the popup
        $this->actingAs($student)->get(route('student.settings.index'))
            ->assertOk()
            ->assertDontSee('ccaPortalTutorialOverlay', false);

        // Next login / fresh session displays the popup again once
        $this->flushSession();

        $this->actingAs($student)->get(route('student.settings.index'))
            ->assertOk()
            ->assertSee('ccaPortalTutorialOverlay', false);
    }

    public function test_permanent_dismissal_stamps_database_and_suppresses_popup(): void
    {
        $student = User::create([
            'name' => 'Dismiss Test Student',
            'email' => 'dismiss-student@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'is_active' => true,
        ]);

        // Permanent opt-out sets onboarding_dismissed_at and persists across requests and fresh sessions
        $this->actingAs($student)
            ->postJson(route('portal.onboarding.dismiss'), ['permanent' => true])
            ->assertOk()
            ->assertJson(['ok' => true, 'permanent' => true]);

        $student->refresh();
        $this->assertNotNull($student->onboarding_dismissed_at);

        $this->actingAs($student)->get(route('student.settings.index'))
            ->assertOk()
            ->assertDontSee('ccaPortalTutorialOverlay', false);

        $this->flushSession();

        $this->actingAs($student)->get(route('student.settings.index'))
            ->assertOk()
            ->assertDontSee('ccaPortalTutorialOverlay', false);
    }

    public function test_first_login_stamps_onboarding_started_at_and_must_change_password_defers_popup(): void
    {
        $student = User::create([
            'name' => 'Preprovisioned Student',
            'email' => 'preprovisioned@example.com',
            'password' => Hash::make('Password123!'),
            'role' => 'student',
            'is_active' => true,
            'must_change_password' => true,
        ]);
        $student->timestamps = false;
        $student->forceFill(['created_at' => now()->subDays(20)])->saveQuietly();

        // Password change guard must take precedence over tutorial popup
        $this->assertFalse($student->shouldShowPortalTutorialPopup());

        // First login stamps onboarding_started_at to now()
        $this->post('/login', [
            'login' => 'preprovisioned@example.com',
            'password' => 'Password123!',
            'portal' => 'student',
        ]);

        $student->refresh();
        $this->assertNotNull($student->onboarding_started_at);

        // Once temporary password is updated, user receives popup
        $student->forceFill(['must_change_password' => false])->saveQuietly();
        $this->assertTrue($student->shouldShowPortalTutorialPopup());
    }

    public function test_guest_cannot_hit_onboarding_dismiss_endpoint(): void
    {
        $this->post(route('portal.onboarding.dismiss'), ['permanent' => true])
            ->assertRedirect(route('login'));
    }
}
