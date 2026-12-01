<?php

namespace Tests\Feature\Admin;

use App\Models\ParentRecord;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentRegistrationSearchSelectTest extends TestCase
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

    private function createSampleStudent(string $first, string $last, string $grade = 'Grade 2'): Student
    {
        return Student::create([
            'student_number' => 'STD-' . rand(1000, 9999),
            'first_name'     => $first,
            'last_name'      => $last,
            'grade_level'    => $grade,
            'gender'         => 'Female',
        ]);
    }

    public function test_create_parent_view_renders_searchable_student_select_component(): void
    {
        $admin = $this->createSuperAdmin();
        $student = $this->createSampleStudent('Zoe', 'Abalos', 'Grade 2');

        $response = $this->actingAs($admin)->get(route('admin.parents.create'));

        $response->assertOk();
        $response->assertSee('cca-search-select', false);
        $response->assertSee('searchable-student-select', false);
        $response->assertSee('data-name="Abalos, Zoe"', false);
        $response->assertSee('data-grade="Grade 2"', false);
        $response->assertSee('Search student name or grade...', false);
    }

    public function test_store_parent_record_with_searchable_linked_student(): void
    {
        $admin = $this->createSuperAdmin();
        $student = $this->createSampleStudent('Bella', 'Abdon', 'Grade 4');

        $postData = [
            'first_name'    => 'Carla',
            'last_name'     => 'Abdon',
            'email'         => 'carla.abdon@example.com',
            'phone'         => '09123456789',
            'occupation'    => 'Engineer',
            'address'       => '123 Main St, Manila',
            'student_ids'   => [$student->id],
            'relationships' => ['Mother'],
        ];

        $response = $this->actingAs($admin)->post(route('admin.parents.store'), $postData);

        $response->assertRedirect(route('admin.parents.index'));
        $this->assertDatabaseHas('parents', [
            'first_name' => 'Carla',
            'last_name'  => 'Abdon',
            'email'      => 'carla.abdon@example.com',
        ]);

        $parent = ParentRecord::where('email', 'carla.abdon@example.com')->first();
        $this->assertNotNull($parent);
        $this->assertTrue($parent->students->contains($student->id));
        $this->assertEquals('Mother', $parent->students->first()->pivot->relationship);
    }

    public function test_edit_parent_view_renders_preselected_searchable_student(): void
    {
        $admin = $this->createSuperAdmin();
        $student = $this->createSampleStudent('Josh', 'Atienza', 'Grade 2');

        $parent = ParentRecord::create([
            'first_name' => 'Roberto',
            'last_name'  => 'Atienza',
            'email'      => 'roberto.atienza@example.com',
            'phone'      => '09171234567',
        ]);
        $parent->students()->attach($student->id, ['relationship' => 'Father']);

        $response = $this->actingAs($admin)->get(route('admin.parents.edit', $parent->id));

        $response->assertOk();
        $response->assertSee('cca-search-select', false);
        $response->assertSee('searchable-student-select', false);
        $response->assertSee('data-name="Atienza, Josh"', false);
        $response->assertSee('selected', false);
        $response->assertSee('Father', false);
    }

    public function test_update_parent_record_updates_linked_students_and_relationships(): void
    {
        $admin = $this->createSuperAdmin();
        $student1 = $this->createSampleStudent('Josh', 'Atienza', 'Grade 2');
        $student2 = $this->createSampleStudent('Kyle', 'Atienza', 'Grade 5');

        $parent = ParentRecord::create([
            'first_name' => 'Roberto',
            'last_name'  => 'Atienza',
            'email'      => 'roberto.atienza@example.com',
            'phone'      => '09171234567',
        ]);
        $parent->students()->attach($student1->id, ['relationship' => 'Father']);

        $updateData = [
            'first_name'    => 'Roberto',
            'last_name'     => 'Atienza',
            'email'         => 'roberto.atienza@example.com',
            'phone'         => '09171234567',
            'occupation'    => 'Architect',
            'address'       => 'Greenhills, San Juan',
            'student_ids'   => [
                $student1->id => $student1->id,
                'new_1'       => $student2->id,
            ],
            'relationships' => [
                $student1->id => 'Father',
                'new_1'       => 'Guardian',
            ],
        ];

        $response = $this->actingAs($admin)->put(route('admin.parents.update', $parent->id), $updateData);

        $response->assertRedirect(route('admin.parents.index'));
        $parent->refresh();
        $this->assertCount(2, $parent->students);
        $this->assertEquals('Father', $parent->students->find($student1->id)->pivot->relationship);
        $this->assertEquals('Guardian', $parent->students->find($student2->id)->pivot->relationship);
    }
}
