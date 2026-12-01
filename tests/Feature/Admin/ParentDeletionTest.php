<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\ParentRecord;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name'              => 'Super Administrator',
            'first_name'        => 'Super',
            'last_name'         => 'Admin',
            'email'             => 'superadmin@example.com',
            'password'          => bcrypt('Password123!'),
            'role'              => 'admin',
            'admin_role'        => 'super_admin',
            'admin_permissions' => ['*'],
            'is_active'         => true,
        ]);
    }

    private function createStaffAdmin(array $permissions = []): User
    {
        return User::create([
            'name'              => 'Staff Member',
            'first_name'        => 'Staff',
            'last_name'         => 'Member',
            'email'             => 'staff@example.com',
            'password'          => bcrypt('Password123!'),
            'role'              => 'admin',
            'admin_role'        => 'staff',
            'admin_permissions' => $permissions,
            'is_active'         => true,
        ]);
    }

    private function createParentWithStudent(): array
    {
        $parentUser = User::create([
            'name'       => 'Maria Santos',
            'first_name' => 'Maria',
            'last_name'  => 'Santos',
            'email'      => 'maria.santos@example.com',
            'password'   => bcrypt('ParentPass123!'),
            'role'       => 'parent',
            'is_active'  => true,
        ]);

        $parent = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Maria',
            'last_name'  => 'Santos',
            'email'      => 'maria.santos@example.com',
            'phone'      => '09123456789',
            'occupation' => 'Accountant',
            'address'    => 'Lipa City, Batangas',
        ]);

        $student = Student::create([
            'first_name'        => 'Gabriel',
            'last_name'         => 'Santos',
            'student_number'    => '2026-DEL-01',
            'grade_level'       => 'Grade 10',
            'enrollment_status' => 'enrolled',
            'lrn'               => '123456789012',
        ]);

        $parent->students()->attach($student->id, ['relationship' => 'Mother']);

        return [$parent, $parentUser, $student];
    }

    public function test_super_admin_can_delete_parent_record(): void
    {
        $admin = $this->createSuperAdmin();
        [$parent, $parentUser, $student] = $this->createParentWithStudent();

        $this->assertDatabaseHas('parents', ['id' => $parent->id]);
        $this->assertDatabaseHas('parent_student', ['parent_id' => $parent->id, 'student_id' => $student->id]);
        $this->assertDatabaseHas('users', ['id' => $parentUser->id]);
        $this->assertDatabaseHas('students', ['id' => $student->id]);

        $response = $this->actingAs($admin)->delete(route('admin.parents.destroy', $parent->id));

        $response->assertRedirect(route('admin.registration.index', ['tab' => 'parents']));
        $response->assertSessionHas('success');

        // Parent record is deleted
        $this->assertDatabaseMissing('parents', ['id' => $parent->id]);

        // Student pivot association is removed
        $this->assertDatabaseMissing('parent_student', ['parent_id' => $parent->id]);

        // Student itself remains completely intact
        $this->assertDatabaseHas('students', ['id' => $student->id, 'student_number' => '2026-DEL-01']);

        // Linked parent user account is removed
        $this->assertDatabaseMissing('users', ['id' => $parentUser->id]);

        // Audit log created
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DELETE_PARENT',
        ]);
    }

    public function test_admin_with_students_permission_can_delete_parent_record_via_ajax(): void
    {
        $staff = $this->createStaffAdmin(['students']);
        [$parent, $parentUser, $student] = $this->createParentWithStudent();

        $response = $this->actingAs($staff)->deleteJson(route('admin.parents.destroy', $parent->id));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'parent_id' => (string) $parent->id,
        ]);

        $this->assertDatabaseMissing('parents', ['id' => $parent->id]);
        $this->assertDatabaseHas('students', ['id' => $student->id]);
    }

    public function test_admin_without_permission_cannot_delete_parent_record(): void
    {
        $staff = $this->createStaffAdmin(['academics']); // No 'students' permission
        [$parent, $parentUser, $student] = $this->createParentWithStudent();

        // Web request: redirected to admin dashboard with error
        $response = $this->actingAs($staff)->delete(route('admin.parents.destroy', $parent->id));
        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('error');

        // JSON / AJAX request: returns 403 Forbidden
        $jsonResponse = $this->actingAs($staff)->deleteJson(route('admin.parents.destroy', $parent->id));
        $jsonResponse->assertStatus(403);

        // Parent record still exists
        $this->assertDatabaseHas('parents', ['id' => $parent->id]);
        $this->assertDatabaseHas('parent_student', ['parent_id' => $parent->id]);
    }

    public function test_parent_views_display_delete_options_for_super_admin(): void
    {
        $admin = $this->createSuperAdmin();
        [$parent, $parentUser, $student] = $this->createParentWithStudent();

        // 1. Check Registration Hub Parents Tab
        $regResponse = $this->actingAs($admin)->get(route('admin.registration.index', ['tab' => 'parents']));
        $regResponse->assertStatus(200);
        $regResponse->assertSee('btn-delete-parent');
        $regResponse->assertSee('deleteParentModal');

        // 2. Check Standalone Parent Directory
        $parentIndexResponse = $this->actingAs($admin)->get(route('admin.parents.index'));
        $parentIndexResponse->assertRedirect(route('admin.registration.index', ['tab' => 'parents']));

        // 3. Check Parent Profile View
        $showResponse = $this->actingAs($admin)->get(route('admin.parents.show', $parent->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Delete Parent Record');
        $showResponse->assertSee('btnOpenDeleteParentModal');
    }
}
