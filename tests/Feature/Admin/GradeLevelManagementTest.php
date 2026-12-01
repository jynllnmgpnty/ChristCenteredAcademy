<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradeLevelManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $currentSchoolYear;
    private SchoolYear $pastSchoolYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role'       => 'admin',
            'admin_role' => 'super_admin',
            'is_active'  => true,
        ]);

        $this->pastSchoolYear = SchoolYear::create([
            'name'       => '2025-2026',
            'start_date' => '2025-06-01',
            'end_date'   => '2026-03-31',
            'is_current' => false,
        ]);

        $this->currentSchoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date'   => '2027-03-31',
            'is_current' => true,
        ]);
    }

    private function createStudent(array $attributes = []): Student
    {
        static $seq = 1000;
        $seq++;
        return Student::create(array_merge([
            'student_number'    => '2026-' . $seq,
            'first_name'        => 'First' . $seq,
            'last_name'         => 'Last' . $seq,
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->currentSchoolYear->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ], $attributes));
    }

    public function test_grade_level_index_defaults_to_active_current_year_data(): void
    {
        // Past Year Student
        $pastStudent = $this->createStudent([
            'student_number'    => '2025-0001',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->pastSchoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id'        => $pastStudent->id,
            'school_year_id'    => $this->pastSchoolYear->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);

        // Current Year Students (2 enrolled in Grade 1, 1 enrolled in Grade 2)
        $currentStu1 = $this->createStudent([
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->currentSchoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id'        => $currentStu1->id,
            'school_year_id'    => $this->currentSchoolYear->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);

        $currentStu2 = $this->createStudent([
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->currentSchoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id'        => $currentStu2->id,
            'school_year_id'    => $this->currentSchoolYear->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        $currentStu3 = $this->createStudent([
            'grade_level'       => 'Grade 2',
            'school_year_id'    => $this->currentSchoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id'        => $currentStu3->id,
            'school_year_id'    => $this->currentSchoolYear->id,
            'grade_level'       => 'Grade 2',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        // Subject assignment in current year vs past year
        $subject1 = Subject::create(['code' => 'ENG-G1', 'name' => 'English 1', 'grade_level' => 'Grade 1']);
        SubjectAssignment::create([
            'subject_id'     => $subject1->id,
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->currentSchoolYear->id,
        ]);

        $subjectPast = Subject::create(['code' => 'SCI-G1', 'name' => 'Science 1', 'grade_level' => 'Grade 1']);
        SubjectAssignment::create([
            'subject_id'     => $subjectPast->id,
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->pastSchoolYear->id,
        ]);

        // Kindergarten subject with 'Kindergarten' in subjects table
        Subject::create(['code' => 'K-READ', 'name' => 'Reading', 'grade_level' => 'Kindergarten']);

        $response = $this->actingAs($this->admin)->get(route('admin.grade-levels.index'));

        $response->assertStatus(200);
        $response->assertViewHas('totalEnrolled', 3); // 2 in Grade 1 + 1 in Grade 2, NOT 4 (which includes past year)

        $gradeLevels = $response->viewData('gradeLevels');
        $grade1 = $gradeLevels->firstWhere('name', 'Grade 1');
        $this->assertEquals(2, $grade1['student_count']); // 2 in active year, NOT 3
        $this->assertEquals(2, $grade1['subject_count']); // 2 curriculum subjects in Grade 1
        $this->assertEquals(1, $grade1['assigned_count']); // 1 assigned teaching load in current year

        $grade2 = $gradeLevels->firstWhere('name', 'Grade 2');
        $this->assertEquals(1, $grade2['student_count']);

        $kinder = $gradeLevels->firstWhere('name', 'Kinder');
        $this->assertEquals(0, $kinder['student_count']);
        $this->assertEquals(1, $kinder['subject_count']); // Matches Kindergarten alias!
    }

    public function test_grade_level_index_can_filter_by_past_school_year(): void
    {
        // Past Year Student
        $pastStudent = $this->createStudent([
            'student_number'    => '2025-0001',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->pastSchoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id'        => $pastStudent->id,
            'school_year_id'    => $this->pastSchoolYear->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.grade-levels.index', [
            'school_year_id' => $this->pastSchoolYear->id,
        ]));

        $response->assertStatus(200);
        $response->assertViewHas('totalEnrolled', 1);

        $gradeLevels = $response->viewData('gradeLevels');
        $grade1 = $gradeLevels->firstWhere('name', 'Grade 1');
        $this->assertEquals(1, $grade1['student_count']);
    }

    public function test_grade_level_show_scopes_students_and_subjects_to_active_year(): void
    {
        // Past student in Grade 1
        $pastStudent = $this->createStudent([
            'student_number'    => '2025-0001',
            'first_name'        => 'Past',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->pastSchoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id'        => $pastStudent->id,
            'school_year_id'    => $this->pastSchoolYear->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);

        // Current student in Grade 1
        $currentStudent = $this->createStudent([
            'student_number'    => '2026-0001',
            'first_name'        => 'Current',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->currentSchoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id'        => $currentStudent->id,
            'school_year_id'    => $this->currentSchoolYear->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.grade-levels.show', 'Grade 1'));

        $response->assertStatus(200);
        $response->assertViewHas('enrolledCount', 1);
        $response->assertSee('Learner, Current');
        $response->assertDontSee('Learner, Past');
    }

    public function test_grade_level_show_search_and_status_filter(): void
    {
        $currentStudent = $this->createStudent([
            'first_name'        => 'Juan',
            'last_name'         => 'Dela Cruz',
            'student_number'    => 'CCA-2026-0001',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->currentSchoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id'        => $currentStudent->id,
            'school_year_id'    => $this->currentSchoolYear->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);

        $otherStudent = $this->createStudent([
            'first_name'        => 'Maria',
            'last_name'         => 'Clara',
            'student_number'    => 'CCA-2026-0002',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->currentSchoolYear->id,
            'enrollment_status' => 'pending',
        ]);
        Enrollment::create([
            'student_id'        => $otherStudent->id,
            'school_year_id'    => $this->currentSchoolYear->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'pending',
            'payment_scheme'    => 'installment',
        ]);

        // Search by name
        $response = $this->actingAs($this->admin)->get(route('admin.grade-levels.show', [
            'gradeLevel' => 'Grade 1',
            'search'     => 'Juan Dela Cruz',
        ]));
        $response->assertStatus(200);
        $response->assertSee('Dela Cruz, Juan');
        $response->assertDontSee('Clara, Maria');

        // Filter by status pending
        $response = $this->actingAs($this->admin)->get(route('admin.grade-levels.show', [
            'gradeLevel' => 'Grade 1',
            'status'     => 'pending',
        ]));
        $response->assertStatus(200);
        $response->assertSee('Clara, Maria');
        $response->assertDontSee('Dela Cruz, Juan');
    }
}
