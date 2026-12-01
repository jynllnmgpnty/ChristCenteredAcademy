<?php

namespace Tests\Feature\Admin;

use App\Models\ClassSchedule;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassScheduleTest extends TestCase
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

    public function test_admin_can_view_create_class_schedule_page(): void
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher('Ana Reyes');
        $sy = $this->createSchoolYear();

        $sub = Subject::create([
            'name'        => 'Mathematics 5',
            'code'        => 'G5-MATH',
            'grade_level' => 'Grade 5',
        ]);

        $assignment = SubjectAssignment::create([
            'teacher_id'     => $teacher->id,
            'subject_id'     => $sub->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.schedules.create'));
        $response->assertStatus(200);
        $response->assertSee('Select Day(s) of the Week');
        $response->assertSee('Mon-Fri');
        $response->assertSee('MWF');
        $response->assertSee('TTh');
        $response->assertSee('Monday');
        $response->assertSee('Wednesday');
        $response->assertSee('Friday');
    }

    public function test_admin_can_add_class_schedule_for_multiple_days(): void
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher('Ana Reyes');
        $sy = $this->createSchoolYear();

        $sub = Subject::create([
            'name'        => 'Science 5',
            'code'        => 'G5-SCI',
            'grade_level' => 'Grade 5',
        ]);

        $assignment = SubjectAssignment::create([
            'teacher_id'     => $teacher->id,
            'subject_id'     => $sub->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);

        $payload = [
            'subject_assignment_id' => $assignment->id,
            'days_of_week'          => ['Monday', 'Wednesday', 'Friday'],
            'start_time'            => '08:00',
            'end_time'              => '09:00',
            'room'                  => 'Science Lab 1',
        ];

        $response = $this->actingAs($admin)->post(route('admin.schedules.store'), $payload);
        $response->assertRedirect(route('admin.schedules.index', ['grade_level' => 'Grade 5']));
        $response->assertSessionHas('success');

        $this->assertEquals(3, ClassSchedule::where('subject_assignment_id', $assignment->id)->count());

        $this->assertDatabaseHas('class_schedules', [
            'subject_assignment_id' => $assignment->id,
            'day_of_week'           => 'Monday',
            'start_time'            => '08:00:00',
            'end_time'              => '09:00:00',
            'room'                  => 'Science Lab 1',
        ]);

        $this->assertDatabaseHas('class_schedules', [
            'subject_assignment_id' => $assignment->id,
            'day_of_week'           => 'Wednesday',
            'start_time'            => '08:00:00',
            'end_time'              => '09:00:00',
            'room'                  => 'Science Lab 1',
        ]);

        $this->assertDatabaseHas('class_schedules', [
            'subject_assignment_id' => $assignment->id,
            'day_of_week'           => 'Friday',
            'start_time'            => '08:00:00',
            'end_time'              => '09:00:00',
            'room'                  => 'Science Lab 1',
        ]);
    }

    public function test_room_conflict_on_one_of_the_selected_days_is_detected(): void
    {
        $admin = $this->createAdmin();
        $teacher1 = $this->createTeacher('Ana Reyes');
        $teacher2 = $this->createTeacher('Carlo Santos');
        $sy = $this->createSchoolYear();

        $sub1 = Subject::create([
            'name'        => 'English 5',
            'code'        => 'G5-ENG',
            'grade_level' => 'Grade 5',
        ]);

        $sub2 = Subject::create([
            'name'        => 'Math 5',
            'code'        => 'G5-MTH',
            'grade_level' => 'Grade 5',
        ]);

        $assignment1 = SubjectAssignment::create([
            'teacher_id'     => $teacher1->id,
            'subject_id'     => $sub1->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);

        $assignment2 = SubjectAssignment::create([
            'teacher_id'     => $teacher2->id,
            'subject_id'     => $sub2->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);

        // Existing schedule on Wednesday in Room 201
        ClassSchedule::create([
            'subject_assignment_id' => $assignment1->id,
            'day_of_week'           => 'Wednesday',
            'start_time'            => '08:00:00',
            'end_time'              => '09:00:00',
            'room'                  => 'Room 201',
        ]);

        // Attempting to schedule Monday, Wednesday in Room 201
        $payload = [
            'subject_assignment_id' => $assignment2->id,
            'days_of_week'          => ['Monday', 'Wednesday'],
            'start_time'            => '08:00',
            'end_time'              => '09:00',
            'room'                  => 'Room 201',
        ];

        $response = $this->actingAs($admin)->post(route('admin.schedules.store'), $payload);
        $response->assertSessionHasErrors('room');

        // Nothing from the second attempt should have been created
        $this->assertEquals(0, ClassSchedule::where('subject_assignment_id', $assignment2->id)->count());
    }

    public function test_legacy_single_day_of_week_is_supported(): void
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher('Liza Gomez');
        $sy = $this->createSchoolYear();

        $sub = Subject::create([
            'name'        => 'Filipino 5',
            'code'        => 'G5-FIL',
            'grade_level' => 'Grade 5',
        ]);

        $assignment = SubjectAssignment::create([
            'teacher_id'     => $teacher->id,
            'subject_id'     => $sub->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);

        $payload = [
            'subject_assignment_id' => $assignment->id,
            'day_of_week'           => 'Tuesday',
            'start_time'            => '10:00',
            'end_time'              => '11:00',
            'room'                  => 'Room 105',
        ];

        $response = $this->actingAs($admin)->post(route('admin.schedules.store'), $payload);
        $response->assertRedirect(route('admin.schedules.index', ['grade_level' => 'Grade 5']));

        $this->assertDatabaseHas('class_schedules', [
            'subject_assignment_id' => $assignment->id,
            'day_of_week'           => 'Tuesday',
            'start_time'            => '10:00:00',
            'end_time'              => '11:00:00',
            'room'                  => 'Room 105',
        ]);
    }

    public function test_back_to_back_classes_do_not_conflict(): void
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

        $assignMath = SubjectAssignment::create([
            'teacher_id'     => $teacher->id,
            'subject_id'     => $subMath->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);
        $assignSci = SubjectAssignment::create([
            'teacher_id'     => $teacher->id,
            'subject_id'     => $subSci->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);

        // Class 1: 08:10 to 09:10 in Room 201 with Teacher Ana
        ClassSchedule::create([
            'subject_assignment_id' => $assignMath->id,
            'day_of_week'           => 'Monday',
            'start_time'            => '08:10:00',
            'end_time'              => '09:10:00',
            'room'                  => 'Room 201',
        ]);

        // Class 2: 09:10 to 10:20 in Room 201 with Teacher Ana (back-to-back, touching boundary at 09:10)
        $payload = [
            'subject_assignment_id' => $assignSci->id,
            'days_of_week'          => ['Monday'],
            'start_time'            => '09:10',
            'end_time'              => '10:20',
            'room'                  => 'Room 201',
        ];

        $response = $this->actingAs($admin)->post(route('admin.schedules.store'), $payload);
        $response->assertRedirect(route('admin.schedules.index', ['grade_level' => 'Grade 5']));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('class_schedules', [
            'subject_assignment_id' => $assignSci->id,
            'day_of_week'           => 'Monday',
            'start_time'            => '09:10:00',
            'end_time'              => '10:20:00',
            'room'                  => 'Room 201',
        ]);
    }

    public function test_create_class_schedule_page_includes_grade_filter(): void
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher();
        $sy = $this->createSchoolYear();

        $sub = Subject::create([
            'name'        => 'Araling Panlipunan 5',
            'code'        => 'G5-AP',
            'grade_level' => 'Grade 5',
        ]);

        SubjectAssignment::create([
            'teacher_id'     => $teacher->id,
            'subject_id'     => $sub->id,
            'grade_level'    => 'Grade 5',
            'school_year_id' => $sy->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.schedules.create'));
        $response->assertStatus(200);
        $response->assertSee('Filter by Grade Level');
        $response->assertSee('id="grade_filter"', false);
        $response->assertSee('data-grade="Grade 5"', false);
    }
}
