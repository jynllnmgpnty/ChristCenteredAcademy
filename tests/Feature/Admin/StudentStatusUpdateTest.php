<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentStatusUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $schoolYear;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'       => 'Admin User',
            'first_name' => 'Admin',
            'last_name'  => 'User',
            'email'      => 'admin_status@ccalipacity.edu.ph',
            'password'   => bcrypt('password'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);

        $this->schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date'   => '2027-03-31',
            'is_current' => true,
        ]);

        $this->student = Student::create([
            'first_name'        => 'Lucas',
            'last_name'         => 'Navarro',
            'student_number'    => 'STU-2026-7777',
            'grade_level'       => 'Grade 3',
            'school_year_id'    => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        Enrollment::create([
            'student_id'        => $this->student->id,
            'school_year_id'    => $this->schoolYear->id,
            'grade_level'       => 'Grade 3',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);
    }

    public function test_admin_can_update_student_status_to_dropped(): void
    {
        $response = $this->actingAs($this->admin)->patchJson(route('admin.students.update-status', $this->student), [
            'status'         => 'dropped',
            'school_year_id' => $this->schoolYear->id,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'status'  => 'dropped',
        ]);

        $this->student->refresh();
        $this->assertEquals('dropped', $this->student->enrollment_status);

        $enrollment = Enrollment::where('student_id', $this->student->id)
            ->where('school_year_id', $this->schoolYear->id)
            ->first();
        $this->assertEquals('dropped', $enrollment->enrollment_status);
    }

    public function test_admin_can_update_student_status_to_transferred(): void
    {
        $response = $this->actingAs($this->admin)->patchJson(route('admin.students.update-status', $this->student), [
            'status'         => 'transferred',
            'school_year_id' => $this->schoolYear->id,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'status'  => 'transferred',
        ]);

        $this->student->refresh();
        $this->assertEquals('transferred', $this->student->enrollment_status);
    }

    public function test_admin_can_update_student_status_back_to_enrolled(): void
    {
        $this->student->update(['enrollment_status' => 'dropped']);

        $response = $this->actingAs($this->admin)->patchJson(route('admin.students.update-status', $this->student), [
            'status'         => 'enrolled',
            'school_year_id' => $this->schoolYear->id,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'status'  => 'enrolled',
        ]);

        $this->student->refresh();
        $this->assertEquals('enrolled', $this->student->enrollment_status);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $response = $this->actingAs($this->admin)->patchJson(route('admin.students.update-status', $this->student), [
            'status' => 'invalid_status_xyz',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['status']);
    }

    public function test_non_admin_cannot_update_student_status(): void
    {
        $studentUser = User::create([
            'name'       => 'Student User',
            'email'      => 'student_test@cca.edu.ph',
            'password'   => bcrypt('password'),
            'role'       => 'student',
            'is_active'  => true,
        ]);

        $response = $this->actingAs($studentUser)->patchJson(route('admin.students.update-status', $this->student), [
            'status' => 'dropped',
        ]);

        $response->assertStatus(403);
    }

    public function test_directory_renders_status_column_and_sticky_classes(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.students.index'));

        $response->assertOk();
        $response->assertSee('<th>Status</th>', false);
        $response->assertSee('col-sticky-chk', false);
        $response->assertSee('col-sticky-student', false);
        $response->assertSee('status-select-pill', false);
    }
}

