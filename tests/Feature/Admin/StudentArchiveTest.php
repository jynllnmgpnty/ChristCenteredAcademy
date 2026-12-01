<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentArchiveTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $schoolYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'       => 'System Admin',
            'first_name' => 'System',
            'last_name'  => 'Admin',
            'email'      => 'admin@ccalipacity.edu.ph',
            'password'   => bcrypt('password'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);

        $this->schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);
    }

    public function test_admin_can_archive_and_restore_a_student_profile(): void
    {
        $student = Student::create([
            'student_number'    => '26-ARCH-01',
            'first_name'        => 'Archive',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 3',
            'school_year_id'    => $this->schoolYear->id,
            'payment_scheme'    => 'installment',
            'enrollment_status' => 'enrolled',
        ]);

        Enrollment::create([
            'student_id'        => $student->id,
            'school_year_id'    => $this->schoolYear->id,
            'grade_level'       => 'Grade 3',
            'enrollment_status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.students.destroy', $student), ['action' => 'archive']);

        $response->assertRedirect(route('admin.students.index'));
        $response->assertSessionHas('success');
        $this->assertEquals('archived', $student->fresh()->enrollment_status);
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'school_year_id' => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);

        $restore = $this->actingAs($this->admin)
            ->delete(route('admin.students.destroy', $student), ['action' => 'unarchive']);

        $restore->assertRedirect(route('admin.students.index'));
        $restore->assertSessionHas('success');
        $this->assertEquals('enrolled', $student->fresh()->enrollment_status);
    }

    public function test_archived_student_is_hidden_from_the_default_directory_but_visible_in_archive_filter(): void
    {
        $student = Student::create([
            'student_number'    => '26-ARCH-02',
            'first_name'        => 'Hidden',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 4',
            'school_year_id'    => $this->schoolYear->id,
            'payment_scheme'    => 'installment',
            'enrollment_status' => 'archived',
        ]);

        Enrollment::create([
            'student_id'        => $student->id,
            'school_year_id'    => $this->schoolYear->id,
            'grade_level'       => 'Grade 4',
            'enrollment_status' => 'enrolled',
        ]);

        $default = $this->actingAs($this->admin)->get(route('admin.students.index'));
        $default->assertOk();
        $default->assertDontSee('26-ARCH-02');

        $archived = $this->actingAs($this->admin)->get(route('admin.students.index', [
            'status_filter' => 'archived',
        ]));
        $archived->assertOk();
        $archived->assertSee('26-ARCH-02');
    }
}
