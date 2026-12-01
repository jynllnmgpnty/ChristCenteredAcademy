<?php

namespace Tests\Feature\Admin;

use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentIndexLazyLoadingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Model::preventLazyLoading(true);
    }

    public function test_student_model_accessors_do_not_violate_lazy_loading_when_unloaded(): void
    {
        $student = Student::create([
            'student_number' => 'STU-TEST-001',
            'first_name' => null,
            'last_name' => null,
            'middle_name' => null,
            'grade_level' => 'Grade 7',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
        ]);

        // Fresh instance without eager loaded relations
        $freshStudent = Student::findOrFail($student->id);

        $this->assertEquals('Unnamed Student', $freshStudent->full_name);
        $this->assertEquals('US', $freshStudent->initials);
        $this->assertEquals('Student', $freshStudent->display_name);
        $this->assertNull($freshStudent->avatar_url);
    }

    public function test_admin_students_index_renders_without_lazy_loading_violations(): void
    {
        $admin = User::create([
            'name' => 'System Admin',
            'first_name' => 'System',
            'last_name' => 'Admin',
            'email' => 'admin@ccalipacity.edu.ph',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $sy = SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-03-31',
            'is_active' => true,
        ]);

        // Student with no user account
        Student::create([
            'student_number' => 'STU-2026-0001',
            'first_name' => 'John',
            'middle_name' => 'D',
            'last_name' => 'Doe',
            'grade_level' => 'Grade 10',
            'school_year_id' => $sy->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'full_payment',
        ]);

        // Student with user account
        $studentUser = User::factory()->create([
            'role' => 'student',
            'name' => 'Jane Smith',
            'first_name' => 'Jane',
            'last_name' => 'Smith',
        ]);

        Student::create([
            'user_id' => $studentUser->id,
            'student_number' => 'STU-2026-0002',
            'first_name' => null,
            'middle_name' => null,
            'last_name' => null,
            'grade_level' => 'Grade 10',
            'school_year_id' => $sy->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.students.index'));

        $response->assertStatus(200);
        $response->assertSee('Doe, John');
        $response->assertSee('Smith, Jane');
    }
}
