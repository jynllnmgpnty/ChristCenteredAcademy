<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\WebauthnKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsMergeSecurityTabTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'admin_role' => User::ADMIN_ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $this->teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_access_system_settings_security_tab(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.index', ['tab' => 'security']));

        $response->assertStatus(200);
        $response->assertSee('Security &amp; 2FA', false);
        $response->assertSee('Biometric 2FA &amp; Passkeys', false);
        $response->assertViewHas('activeTab', 'security');
        $response->assertViewHas('webauthnKeys');
    }

    public function test_admin_account_settings_redirects_to_settings_security_tab(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.account-settings.index'));

        $response->assertRedirect(route('admin.settings.index', ['tab' => 'security']));
    }

    public function test_non_admin_cannot_access_admin_settings(): void
    {
        $response = $this->actingAs($this->teacher)->get(route('admin.settings.index'));

        $response->assertStatus(403);
    }
}

