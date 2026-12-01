<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminDeleteUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_super_admin_cannot_delete_users()
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
        ]);

        $targetUser = User::factory()->create([
            'role' => 'teacher',
        ]);

        $response = $this->actingAs($teacher)
            ->deleteJson("/api/users/{$targetUser->id}");

        $response->assertStatus(403);
        $this->assertNull($targetUser->fresh()->deleted_at);
    }

    public function test_super_admin_cannot_delete_own_account()
    {
        $superAdmin = User::factory()->create([
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'email' => 'admin@ccalipacity.edu.ph',
        ]);

        $response = $this->actingAs($superAdmin)
            ->deleteJson("/api/users/{$superAdmin->id}");

        $response->assertStatus(400);
        $response->assertJson([
            'success' => false,
            'error' => 'Safety Guard: You cannot delete your own account.',
        ]);
        $this->assertNull($superAdmin->fresh()->deleted_at);
    }

    public function test_last_remaining_super_admin_cannot_be_deleted()
    {
        // One root super admin
        $superAdmin1 = User::factory()->create([
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'email' => 'admin@ccalipacity.edu.ph',
        ]);

        // A second super admin who is acting
        $superAdmin2 = User::factory()->create([
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'email' => 'second_super@example.com',
        ]);

        // If superAdmin2 tries to delete root admin
        $res = $this->actingAs($superAdmin2)
            ->deleteJson("/api/users/{$superAdmin1->id}");

        $res->assertStatus(400);

        // Delete superAdmin2 first so only 1 super admin remains
        $superAdmin2->delete();

        // Now if someone attempts to delete the last super admin, it should fail
        $res2 = $this->actingAs($superAdmin1)
            ->deleteJson("/api/users/{$superAdmin1->id}");

        $res2->assertStatus(400);
    }

    public function test_super_admin_can_soft_delete_user_and_creates_audit_log()
    {
        $superAdmin = User::factory()->create([
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'email' => 'admin@ccalipacity.edu.ph',
        ]);

        $teacher = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'johndoe@example.com',
            'role' => 'teacher',
        ]);

        $response = $this->actingAs($superAdmin)
            ->deleteJson("/api/users/{$teacher->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'user_id' => $teacher->id,
        ]);

        // Check soft delete in database
        $this->assertSoftDeleted('users', [
            'id' => $teacher->id,
        ]);

        // Check audit log
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DELETE_USER',
            'user_id' => $superAdmin->id,
        ]);
    }
}
