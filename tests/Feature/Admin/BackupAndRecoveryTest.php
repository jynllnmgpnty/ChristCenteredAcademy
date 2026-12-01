<?php

namespace Tests\Feature\Admin;

use App\Models\SystemBackup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BackupAndRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'admin_permissions' => ['*'],
            'is_active' => true,
            'password' => Hash::make('AdminSecret123!'),
        ]);

        $this->student = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
        ]);
    }

    /**
     * Unauthenticated users must be redirected to login.
     */
    public function test_guests_cannot_access_backup_settings(): void
    {
        $response = $this->get(route('admin.settings.index'));
        $response->assertRedirect(route('login', ['portal' => 'admin']));
    }

    /**
     * Non-admin roles (e.g. students) must be forbidden.
     */
    public function test_students_cannot_access_backup_settings(): void
    {
        $response = $this->actingAs($this->student)->get(route('admin.settings.index'));
        $response->assertStatus(403);
    }

    /**
     * Authorized administrators can view backup settings and health diagnostics.
     */
    public function test_admin_can_view_backup_settings(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.index'));
        $response->assertStatus(200);
        $response->assertSee('System Settings');
        $response->assertSee('Disaster Recovery');
        $response->assertSee('Available System Archives');
    }

    /**
     * Deletion requires correct administrator password.
     */
    public function test_backup_deletion_requires_password_verification(): void
    {
        $backup = SystemBackup::create([
            'filename' => 'test_backup.sql.gz',
            'disk' => 'local',
            'path' => 'backups/database/test_backup.sql.gz',
            'type' => 'database',
            'size_bytes' => 1024,
            'status' => 'completed',
            'created_by' => $this->admin->id,
        ]);

        // Wrong password attempt
        $response = $this->actingAs($this->admin)->delete(route('admin.settings.backups.destroy', $backup->id), [
            'password' => 'WrongPassword',
        ]);
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('system_backups', ['id' => $backup->id]);

        // Correct password attempt
        $response = $this->actingAs($this->admin)->delete(route('admin.settings.backups.destroy', $backup->id), [
            'password' => 'AdminSecret123!',
        ]);
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('system_backups', ['id' => $backup->id]);
    }

    /**
     * Restoration requires both password and exact 'RESTORE' confirmation string.
     */
    public function test_backup_restoration_requires_strict_safeguards(): void
    {
        $backup = SystemBackup::create([
            'filename' => 'test_restore.sql.gz',
            'disk' => 'local',
            'path' => 'backups/database/test_restore.sql.gz',
            'type' => 'database',
            'size_bytes' => 1024,
            'status' => 'completed',
            'created_by' => $this->admin->id,
        ]);

        // Missing confirmation phrase
        $response = $this->actingAs($this->admin)->post(route('admin.settings.backups.restore', $backup->id), [
            'password' => 'AdminSecret123!',
            'confirmation_code' => 'NOPE',
        ]);
        $response->assertSessionHas('error');

        // Wrong password with confirmation phrase
        $response = $this->actingAs($this->admin)->post(route('admin.settings.backups.restore', $backup->id), [
            'password' => 'WrongPassword',
            'confirmation_code' => 'RESTORE',
        ]);
        $response->assertSessionHas('error');
    }
}
