<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $regularAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->superAdmin = User::create([
            'name' => 'Super Administrator',
            'first_name' => 'Super',
            'last_name' => 'Administrator',
            'email' => 'admin@ccalipacity.edu.ph',
            'role' => 'admin',
            'admin_role' => User::ADMIN_ROLE_SUPER_ADMIN,
            'admin_permissions' => ['*'],
            'password' => bcrypt('AdminPassword123!'),
            'is_active' => true,
        ]);

        $this->regularAdmin = User::create([
            'name' => 'Regular Secretary',
            'first_name' => 'Regular',
            'last_name' => 'Secretary',
            'email' => 'secretary@ccalipacity.edu.ph',
            'role' => 'admin',
            'admin_role' => User::ADMIN_ROLE_SECRETARY,
            'admin_permissions' => User::ADMIN_ROLE_PRESETS[User::ADMIN_ROLE_SECRETARY],
            'password' => bcrypt('Secretary123!'),
            'is_active' => true,
        ]);
    }

    public function test_superadmin_can_view_create_staff_page(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.staff.create'));

        $response->assertOk();
        $response->assertSee('Create Staff Account');
        $response->assertSee('Live Access Card Preview');
        $response->assertSee('School Secretary');
        $response->assertSee('Finance Officer');
        $response->assertSee('Registrar');
        $response->assertSee('Super Admin');
        $response->assertSee('Financial Management &amp; Billing', false);
        $response->assertSee('Pupil Accounting Files');
        $response->assertSee('Standalone Documents hub');
        $response->assertSee('Document Predictive Analytics');
        $response->assertSee('Marjuru chatbot analytics');
    }

    public function test_superadmin_can_create_administrative_staff_with_preset_and_custom_permissions(): void
    {
        $postData = [
            'first_name' => 'Maria',
            'middle_name' => 'Santos',
            'last_name' => 'Dela Cruz',
            'email' => 'maria.delacruz@ccalipacity.edu.ph',
            'phone' => '09171234567',
            'role' => 'admin',
            'admin_role' => 'Registrar',
            'admin_permissions' => ['students', 'academics', 'documents', 'data_export'],
            'password' => 'SecurePass1234!',
        ];

        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.store'), $postData);

        $response->assertRedirect(route('admin.staff.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'maria.delacruz@ccalipacity.edu.ph',
            'first_name' => 'Maria',
            'middle_name' => 'Santos',
            'last_name' => 'Dela Cruz',
            'name' => 'Maria S. Dela Cruz',
            'role' => 'admin',
            'admin_role' => 'Registrar',
            'phone' => '09171234567',
            'is_active' => true,
        ]);

        $created = User::where('email', 'maria.delacruz@ccalipacity.edu.ph')->first();
        $this->assertEquals(['students', 'academics', 'documents', 'data_export'], $created->admin_permissions);
    }

    public function test_superadmin_can_create_teacher_account(): void
    {
        $postData = [
            'first_name' => 'Juan',
            'last_name' => 'Reyes',
            'email' => 'juan.reyes@ccalipacity.edu.ph',
            'phone' => '09189876543',
            'role' => 'teacher',
            'admin_role' => 'Faculty Teacher',
        ];

        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.store'), $postData);

        $response->assertRedirect(route('admin.staff.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'juan.reyes@ccalipacity.edu.ph',
            'role' => 'teacher',
            'admin_role' => 'Faculty Teacher',
        ]);
    }

    public function test_regular_admin_cannot_create_administrative_staff_account(): void
    {
        $postData = [
            'first_name' => 'Hacker',
            'last_name' => 'Admin',
            'email' => 'hacker@ccalipacity.edu.ph',
            'role' => 'admin',
            'admin_role' => 'super_admin',
        ];

        $response = $this->actingAs($this->regularAdmin)->post(route('admin.staff.store'), $postData);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('users', ['email' => 'hacker@ccalipacity.edu.ph']);
    }

    public function test_superadmin_can_view_edit_staff_page(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.staff.edit', $this->regularAdmin));

        $response->assertOk();
        $response->assertSee('Update Staff Profile');
        $response->assertSee('Live Access Card Preview');
        $response->assertSee($this->regularAdmin->email);
        $response->assertSee($this->regularAdmin->name);
    }

    public function test_superadmin_can_update_staff_permissions_and_details(): void
    {
        $updateData = [
            'first_name' => 'Regular Updated',
            'middle_name' => 'G.',
            'last_name' => 'Secretary',
            'email' => $this->regularAdmin->email,
            'phone' => '09998887777',
            'role' => 'admin',
            'admin_role' => 'Finance Officer',
            'admin_permissions' => ['finance', 'analytics', 'data_export'],
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->superAdmin)->put(route('admin.staff.update', $this->regularAdmin), $updateData);

        $response->assertRedirect(route('admin.staff.index'));
        $this->regularAdmin->refresh();

        $this->assertEquals('Regular Updated', $this->regularAdmin->first_name);
        $this->assertEquals('Finance Officer', $this->regularAdmin->admin_role);
        $this->assertEquals(['finance', 'analytics', 'data_export'], $this->regularAdmin->admin_permissions);
    }

    public function test_superadmin_cannot_deactivate_master_admin_or_self(): void
    {
        // Try deactivating self
        $response = $this->actingAs($this->superAdmin)->delete(route('admin.staff.destroy', $this->superAdmin));
        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->superAdmin->refresh();
        $this->assertTrue((bool)$this->superAdmin->is_active);
    }
}
