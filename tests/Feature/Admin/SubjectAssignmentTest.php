<?php

namespace Tests\Feature\Admin;

use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name'       => 'System Administrator',
            'first_name' => 'System',
            'last_name'  => 'Admin',
            'email'      => 'admin@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);
    }

    private function createTeacher(string $name = 'Ana Reyes'): User
    {
        return User::create([
            'name'       => $name,
            'first_name' => explode(' ', $name)[0],
            'last_name'  => explode(' ', $name)[1] ?? 'Faculty',
            'email'      => strtolower(str_replace(' ', '.', $name)) . '@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'teacher',
            'is_active'  => true,
        ]);
    }

    private function createSchoolYear(): SchoolYear
    {
        return SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_active'  => true,
        ]);
    }

    public function test_admin_can_view_create_teaching_load_page(): void
    {
        $admin = $this->createAdmin();
        $this->createTeacher('Ana Reyes');
        $this->createSchoolYear();

        $sub1 = Subject::create([
            'name'        => 'Mathematics 5',
            'code'        => 'G5-MATH',
            'grade_level' => 'Grade 5',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.assignments.create'));
        $response->assertStatus(200);
        $response->assertSee('1. Select Grade Level');
        $response->assertSee('4. Select Subject(s)');
        $response->assertSee('G5-MATH');
        $response->assertSee('Mathematics 5');
    }

    public function test_admin_can_assign_multiple_grade_5_subjects_to_a_teacher(): void
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher('Ana Reyes');
        $sy = $this->createSchoolYear();

        $subMath = Subject::create([
            'name'        => 'Mathematics 5',
            'code'        => 'G5-MATH',
            'grade_level' => 'Grade 5',
        ]);
        $subSci = Subject::create([
            'name'        => 'Science 5',
            'code'        => 'G5-SCI',
            'grade_level' => 'Grade 5',
        ]);
        $subEng = Subject::create([
            'name'        => 'English 5',
            'code'        => 'G5-ENG',
            'grade_level' => 'Grade 5',
        ]);

        $payload = [
            'teacher_id'     => $teacher->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
            'subject_ids'    => [$subMath->id, $subSci->id, $subEng->id],
        ];

        $response = $this->actingAs($admin)->post(route('admin.assignments.store'), $payload);

        $response->assertRedirect(route('admin.assignments.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('subject_assignments', [
            'teacher_id'     => $teacher->id,
            'subject_id'     => $subMath->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);
        $this->assertDatabaseHas('subject_assignments', [
            'teacher_id'     => $teacher->id,
            'subject_id'     => $subSci->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);
        $this->assertDatabaseHas('subject_assignments', [
            'teacher_id'     => $teacher->id,
            'subject_id'     => $subEng->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);
        $this->assertEquals(3, SubjectAssignment::where('teacher_id', $teacher->id)->count());
    }

    public function test_duplicate_subject_assignments_in_same_sy_and_grade_are_prevented(): void
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher('Ana Reyes');
        $sy = $this->createSchoolYear();

        $subMath = Subject::create([
            'name'        => 'Mathematics 5',
            'code'        => 'G5-MATH',
            'grade_level' => 'Grade 5',
        ]);

        // First assignment
        SubjectAssignment::create([
            'teacher_id'     => $teacher->id,
            'subject_id'     => $subMath->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);

        // Attempting to assign again
        $payload = [
            'teacher_id'     => $teacher->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
            'subject_ids'    => [$subMath->id],
        ];

        $response = $this->actingAs($admin)->post(route('admin.assignments.store'), $payload);
        $response->assertSessionHasErrors('subject_ids');
        $this->assertEquals(1, SubjectAssignment::where('subject_id', $subMath->id)->count());
    }

    public function test_legacy_single_subject_id_is_supported(): void
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher('Carlo Santos');
        $sy = $this->createSchoolYear();

        $sub = Subject::create([
            'name'        => 'Filipino 5',
            'code'        => 'G5-FIL',
            'grade_level' => 'Grade 5',
        ]);

        $payload = [
            'teacher_id'     => $teacher->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
            'subject_id'     => $sub->id,
        ];

        $response = $this->actingAs($admin)->post(route('admin.assignments.store'), $payload);
        $response->assertRedirect(route('admin.assignments.index'));

        $this->assertDatabaseHas('subject_assignments', [
            'teacher_id'     => $teacher->id,
            'subject_id'     => $sub->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);
    }

    public function test_assignments_index_renders_teacher_avatar_or_initials(): void
    {
        $admin = $this->createAdmin();
        $teacherWithAvatar = $this->createTeacher('Denzel Blue');
        $teacherWithAvatar->avatar = 'https://example.com/avatar.jpg';
        $teacherWithAvatar->save();

        $sy = $this->createSchoolYear();
        $sub = Subject::create([
            'name'        => 'Music 5',
            'code'        => 'G5-MUS',
            'grade_level' => 'Grade 5',
        ]);

        SubjectAssignment::create([
            'teacher_id'     => $teacherWithAvatar->id,
            'subject_id'     => $sub->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.assignments.index'));
        $response->assertStatus(200);
        $response->assertSee('https://example.com/avatar.jpg');
        $response->assertSee('Denzel Blue');
    }

    public function test_non_academic_routines_do_not_appear_in_create_teaching_load_dropdown(): void
    {
        $admin = $this->createAdmin();
        $this->createTeacher('Carla Santos');
        $this->createSchoolYear();

        Subject::create([
            'name'        => 'Araling Panlipunan 5',
            'code'        => 'G5-AP',
            'grade_level' => 'Grade 5',
            'is_subject'  => true,
        ]);

        Subject::create([
            'name'        => 'Morning Recess',
            'code'        => 'G5-REC',
            'grade_level' => 'Grade 5',
            'is_subject'  => false,
        ]);

        Subject::create([
            'name'        => 'Lunch Break',
            'code'        => 'G5-LUNCH',
            'grade_level' => 'Grade 5',
            'is_subject'  => false,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.assignments.create'));
        $response->assertStatus(200);
        $response->assertSee('Araling Panlipunan 5');
        $response->assertDontSee('Morning Recess');
        $response->assertDontSee('Lunch Break');
    }

    public function test_assigning_non_academic_subject_as_teaching_load_is_rejected(): void
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher('Carla Santos');
        $sy = $this->createSchoolYear();

        $recess = Subject::create([
            'name'        => 'Morning Recess',
            'code'        => 'G5-REC',
            'grade_level' => 'Grade 5',
            'is_subject'  => false,
        ]);

        $payload = [
            'teacher_id'     => $teacher->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
            'subject_ids'    => [$recess->id],
        ];

        $response = $this->actingAs($admin)->post(route('admin.assignments.store'), $payload);
        $response->assertSessionHasErrors('subject_ids');
        $this->assertEquals(0, SubjectAssignment::where('subject_id', $recess->id)->count());
    }

    public function test_non_academic_routines_are_excluded_from_teaching_loads_index(): void
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher('Carla Santos');
        $sy = $this->createSchoolYear();

        $academicSubj = Subject::create([
            'name'        => 'Science 5',
            'code'        => 'G5-SCI',
            'grade_level' => 'Grade 5',
            'is_subject'  => true,
        ]);

        $routineSubj = Subject::create([
            'name'        => 'Dismissal Routine',
            'code'        => 'G5-DISM',
            'grade_level' => 'Grade 5',
            'is_subject'  => false,
        ]);

        // Academic assignment
        SubjectAssignment::create([
            'teacher_id'     => $teacher->id,
            'subject_id'     => $academicSubj->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);

        // Routine assignment (e.g. legacy/schedule placeholder)
        SubjectAssignment::create([
            'teacher_id'     => $teacher->id,
            'subject_id'     => $routineSubj->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.assignments.index'));
        $response->assertStatus(200);
        $response->assertSee('Science 5');
        $response->assertDontSee('Dismissal Routine');
    }
}
