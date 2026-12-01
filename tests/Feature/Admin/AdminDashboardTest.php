<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_access_dashboard_without_server_error(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'admin_role' => User::ADMIN_ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200)
            ->assertSee('admin-hero-top-bar', false)
            ->assertSee('Executive Command Center')
            ->assertSee('admin-hero-meta-pills', false)
            ->assertSee('adminHeroLiveClock', false);
    }
}
