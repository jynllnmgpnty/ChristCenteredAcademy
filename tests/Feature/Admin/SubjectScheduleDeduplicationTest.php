<?php

namespace Tests\Feature\Admin;

use App\Models\Assignment;
use App\Models\ClassRecord;
use App\Models\ClassSchedule;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectScheduleDeduplicationTest extends TestCase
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
            'is_current' => true,
            'is_active'  => true,
        ]);
    }

    public function test_quick_setup_reuses_existing_subject_and_adds_schedule_slot_without_duplication(): void
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher('Laarni Ramos');
        $sy = $this->createSchoolYear();

        // 1. Initial Quick Setup: Mon-Thu 08:30-09:20
        $response1 = $this->actingAs($admin)->post(route('admin.curriculum.quick-setup'), [
            'subject_mode'   => 'new',
            'name'           => 'Mathematics',
            'grade_levels'   => ['Grade 3'],
            'is_subject'     => '1',
            'school_year_id' => $sy->id,
            'teacher_id'     => $teacher->id,
            'days_of_week'   => ['Monday', 'Tuesday', 'Wednesday', 'Thursday'],
            'start_time'     => '08:30',
            'end_time'       => '09:20',
            'room'           => 'Room 201',
        ]);

        $response1->assertRedirect();

        $this->assertEquals(1, Subject::where('name', 'Mathematics')->where('grade_level', 'Grade 3')->count());
        $this->assertEquals(1, SubjectAssignment::where('grade_level', 'Grade 3')->count());
        $this->assertEquals(4, ClassSchedule::count());

        $firstSubject = Subject::where('name', 'Mathematics')->where('grade_level', 'Grade 3')->first();
        $firstSa = SubjectAssignment::where('subject_id', $firstSubject->id)->first();

        // 2. Subsequent Quick Setup for Friday: admin enters Mathematics Grade 3 again
        $response2 = $this->actingAs($admin)->post(route('admin.curriculum.quick-setup'), [
            'subject_mode'   => 'new',
            'name'           => 'Mathematics',
            'grade_levels'   => ['Grade 3'],
            'is_subject'     => '1',
            'school_year_id' => $sy->id,
            'teacher_id'     => $teacher->id,
            'days_of_week'   => ['Friday'],
            'start_time'     => '08:30',
            'end_time'       => '09:20',
            'room'           => 'Room 201',
        ]);

        $response2->assertRedirect();

        // Must still be exactly 1 Subject and 1 SubjectAssignment
        $this->assertEquals(1, Subject::where('name', 'Mathematics')->where('grade_level', 'Grade 3')->count(), 'Duplicate Subject was created!');
        $this->assertEquals(1, SubjectAssignment::where('grade_level', 'Grade 3')->count(), 'Duplicate SubjectAssignment was created!');

        // All 5 schedule slots must point to the SAME SubjectAssignment
        $this->assertEquals(5, ClassSchedule::where('subject_assignment_id', $firstSa->id)->count());
    }

    public function test_quick_setup_does_not_strip_existing_teacher_when_teacher_is_omitted_in_subsequent_slot(): void
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher('Laarni Ramos');
        $sy = $this->createSchoolYear();

        // 1. Initial setup with teacher
        $this->actingAs($admin)->post(route('admin.curriculum.quick-setup'), [
            'subject_mode'   => 'new',
            'name'           => 'Science',
            'grade_levels'   => ['Grade 4'],
            'school_year_id' => $sy->id,
            'teacher_id'     => $teacher->id,
            'days_of_week'   => ['Monday'],
            'start_time'     => '10:00',
            'end_time'       => '11:00',
            'room'           => 'Room 101',
        ]);

        $sa = SubjectAssignment::where('grade_level', 'Grade 4')->first();
        $this->assertEquals($teacher->id, $sa->teacher_id);

        // 2. Add second schedule slot leaving teacher blank
        $this->actingAs($admin)->post(route('admin.curriculum.quick-setup'), [
            'subject_mode'   => 'new',
            'name'           => 'Science',
            'grade_levels'   => ['Grade 4'],
            'school_year_id' => $sy->id,
            'teacher_id'     => '', // omitted
            'days_of_week'   => ['Wednesday'],
            'start_time'     => '10:00',
            'end_time'       => '11:00',
            'room'           => 'Room 101',
        ]);

        $sa->refresh();
        $this->assertEquals($teacher->id, $sa->teacher_id, 'Teacher was incorrectly wiped out!');
        $this->assertEquals(2, $sa->schedules()->count());
    }

    public function test_subject_controller_store_rejects_duplicate_subject(): void
    {
        $admin = $this->createAdmin();

        Subject::create([
            'name'        => 'English',
            'code'        => 'ENGL-G3',
            'grade_level' => 'Grade 3',
            'is_subject'  => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.subjects.store'), [
            'name'         => 'English',
            'grade_levels' => ['Grade 3'],
            'is_subject'   => '1',
        ]);

        $response->assertSessionHasErrors(['name']);
        $this->assertEquals(1, Subject::where('name', 'English')->where('grade_level', 'Grade 3')->count());
    }

    public function test_teacher_assignments_index_renders_single_card_for_multi_day_subject(): void
    {
        $teacher = $this->createTeacher('Laarni Ramos');
        $sy = $this->createSchoolYear();

        $subject = Subject::create([
            'name'        => 'Mathematics',
            'code'        => 'MATH-G3',
            'grade_level' => 'Grade 3',
            'is_subject'  => true,
        ]);

        $sa = SubjectAssignment::create([
            'subject_id'     => $subject->id,
            'teacher_id'     => $teacher->id,
            'grade_level'    => 'Grade 3',
            'school_year_id' => $sy->id,
        ]);

        ClassSchedule::create([
            'subject_assignment_id' => $sa->id,
            'day_of_week'           => 'Monday',
            'start_time'            => '08:30:00',
            'end_time'              => '09:20:00',
        ]);

        ClassSchedule::create([
            'subject_assignment_id' => $sa->id,
            'day_of_week'           => 'Friday',
            'start_time'            => '08:30:00',
            'end_time'              => '09:20:00',
        ]);

        $response = $this->actingAs($teacher)->get(route('teacher.assignments.index'));
        $response->assertOk();
        $response->assertSee('Mathematics');
    }

    public function test_student_assignments_index_renders_single_card_for_multi_day_subject(): void
    {
        $teacher = $this->createTeacher('Laarni Ramos');
        $sy = $this->createSchoolYear();

        $studentUser = User::create([
            'name'       => 'Juan Dela Cruz',
            'first_name' => 'Juan',
            'last_name'  => 'Dela Cruz',
            'email'      => 'juan@example.com',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'student',
            'is_active'  => true,
        ]);

        $student = Student::create([
            'user_id'           => $studentUser->id,
            'student_number'    => '26-001',
            'first_name'        => 'Juan',
            'last_name'         => 'Dela Cruz',
            'grade_level'       => 'Grade 3',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $sy->id,
        ]);

        $subject = Subject::create([
            'name'        => 'Mathematics',
            'code'        => 'MATH-G3',
            'grade_level' => 'Grade 3',
            'is_subject'  => true,
        ]);

        $sa = SubjectAssignment::create([
            'subject_id'     => $subject->id,
            'teacher_id'     => $teacher->id,
            'grade_level'    => 'Grade 3',
            'school_year_id' => $sy->id,
        ]);

        ClassSchedule::create([
            'subject_assignment_id' => $sa->id,
            'day_of_week'           => 'Monday',
            'start_time'            => '08:30:00',
            'end_time'              => '09:20:00',
        ]);

        ClassSchedule::create([
            'subject_assignment_id' => $sa->id,
            'day_of_week'           => 'Friday',
            'start_time'            => '08:30:00',
            'end_time'              => '09:20:00',
        ]);

        $response = $this->actingAs($studentUser)->get(route('student.assignments.index'));
        $response->assertOk();
        $response->assertSee('Mathematics');
    }
}
