<?php

namespace Tests\Feature;

use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAssignmentFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private User $studentUser;
    private Student $student;
    private SchoolYear $schoolYear;
    private Subject $academicSubject;
    private Subject $noTeacherSubject;
    private Subject $recessSubject;
    private Subject $arrivalSubject;
    private SubjectAssignment $academicLoad;
    private SubjectAssignment $recessLoad;
    private SubjectAssignment $arrivalLoad;
    private SubjectAssignment $noTeacherLoad;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolYear = SchoolYear::create([
            'name' => 'S.Y. 2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-03-31',
            'is_current' => true,
        ]);

        $this->teacher = User::create([
            'name' => 'Teacher Santos',
            'first_name' => 'Teacher',
            'last_name' => 'Santos',
            'email' => 'teacher.santos@test.com',
            'role' => 'teacher',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->studentUser = User::create([
            'name' => 'Denzel Garcia',
            'first_name' => 'Denzel',
            'last_name' => 'Garcia',
            'email' => 'denzel.garcia@test.com',
            'role' => 'student',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'student_number' => 'SN-23-039',
            'lrn' => '123456789012',
            'first_name' => 'Denzel',
            'last_name' => 'Garcia',
            'grade_level' => 'Grade 10',
            'school_year_id' => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);

        $this->academicSubject = Subject::create([
            'name' => 'Mathematics 10',
            'code' => 'MATH10',
            'grade_level' => 'Grade 10',
        ]);

        $this->noTeacherSubject = Subject::create([
            'name' => 'Science 10',
            'code' => 'SCI10',
            'grade_level' => 'Grade 10',
        ]);

        $this->recessSubject = Subject::create([
            'name' => 'Recess Break',
            'code' => 'RECESS',
            'grade_level' => 'Grade 10',
            'is_subject' => false,
        ]);

        $this->arrivalSubject = Subject::create([
            'name' => 'Arrival Time & Flag Ceremony',
            'code' => 'ARRIVAL',
            'grade_level' => 'Grade 10',
            'is_subject' => false,
        ]);

        // 1. Valid academic load with assigned teacher
        $this->academicLoad = SubjectAssignment::create([
            'subject_id' => $this->academicSubject->id,
            'teacher_id' => $this->teacher->id,
            'grade_level' => 'Grade 10',
            'school_year_id' => $this->schoolYear->id,
        ]);

        // 2. Non-academic routine load (Recess)
        $this->recessLoad = SubjectAssignment::create([
            'subject_id' => $this->recessSubject->id,
            'teacher_id' => $this->teacher->id,
            'grade_level' => 'Grade 10',
            'school_year_id' => $this->schoolYear->id,
        ]);

        // 3. Routine arrival load (Arrival Time & Flag Ceremony)
        $this->arrivalLoad = SubjectAssignment::create([
            'subject_id' => $this->arrivalSubject->id,
            'teacher_id' => $this->teacher->id,
            'grade_level' => 'Grade 10',
            'school_year_id' => $this->schoolYear->id,
        ]);

        // 4. Subject without assigned teacher
        $this->noTeacherLoad = SubjectAssignment::create([
            'subject_id' => $this->noTeacherSubject->id,
            'teacher_id' => null,
            'grade_level' => 'Grade 10',
            'school_year_id' => $this->schoolYear->id,
        ]);
    }

    public function test_academic_only_scope_filters_out_recess_arrival_and_teacherless_loads(): void
    {
        $filtered = SubjectAssignment::academicOnly()->pluck('id')->all();

        $this->assertContains($this->academicLoad->id, $filtered);
        $this->assertNotContains($this->recessLoad->id, $filtered);
        $this->assertNotContains($this->arrivalLoad->id, $filtered);
        $this->assertNotContains($this->noTeacherLoad->id, $filtered);
    }

    public function test_student_assignments_index_only_displays_academic_loads(): void
    {
        $response = $this->actingAs($this->studentUser)
            ->get(route('student.assignments.index'));

        $response->assertStatus(200);
        $response->assertSee('Mathematics 10');
        $response->assertDontSee('Recess Break');
        $response->assertDontSee('Arrival Time & Flag Ceremony');
    }

    public function test_student_cannot_view_assignments_for_non_academic_load(): void
    {
        $response = $this->actingAs($this->studentUser)
            ->get(route('student.assignments.index', ['subject_load_id' => $this->recessLoad->id]));

        $response->assertRedirect(route('student.assignments.index'));
        $response->assertSessionHas('warning', 'The selected class is not an academic subject or has no active assigned faculty.');
    }

    public function test_student_cannot_view_assignments_for_teacherless_load(): void
    {
        $response = $this->actingAs($this->studentUser)
            ->get(route('student.assignments.index', ['subject_load_id' => $this->noTeacherLoad->id]));

        $response->assertRedirect(route('student.assignments.index'));
        $response->assertSessionHas('warning', 'The selected class is not an academic subject or has no active assigned faculty.');
    }

    public function test_teacher_cannot_post_assignment_on_non_academic_load(): void
    {
        $response = $this->actingAs($this->teacher)
            ->post(route('teacher.assignments.store'), [
                'subject_assignment_id' => $this->recessLoad->id,
                'title' => 'Recess Snack Check',
                'type' => 'assignment',
                'quarter' => 1,
                'due_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'total_points' => 10,
            ]);

        $response->assertSessionHas('error', 'Cannot post classwork for routine or break periods (Recess, Lunch, Break).');
    }
}
