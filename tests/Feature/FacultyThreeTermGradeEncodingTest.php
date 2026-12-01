<?php

namespace Tests\Feature;

use App\Imports\GradesImport;
use App\Models\Grade;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class FacultyThreeTermGradeEncodingTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private SchoolYear $schoolYear;
    private Subject $subject;
    private SubjectAssignment $assignment;
    private Student $student1;
    private Student $student2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::create([
            'name'       => 'Maria Santos',
            'first_name' => 'Maria',
            'last_name'  => 'Santos',
            'email'      => 'maria.santos@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'teacher',
            'is_active'  => true,
        ]);

        $this->schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_active'  => true,
        ]);

        $this->subject = Subject::create([
            'name'        => 'Mathematics 4',
            'code'        => 'MATH4',
            'grade_level' => 'Grade 4',
            'is_active'   => true,
        ]);

        $this->assignment = SubjectAssignment::create([
            'teacher_id'     => $this->teacher->id,
            'subject_id'     => $this->subject->id,
            'school_year_id' => $this->schoolYear->id,
            'grade_level'    => 'Grade 4',
        ]);

        $user1 = User::create([
            'name'       => 'Juan Dela Cruz',
            'email'      => 'juan.delacruz@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'student',
            'is_active'  => true,
        ]);

        $this->student1 = Student::create([
            'user_id'           => $user1->id,
            'student_number'    => '2026-0001',
            'lrn'               => '109876543210',
            'first_name'        => 'Juan',
            'last_name'         => 'Dela Cruz',
            'grade_level'       => 'Grade 4',
            'school_year_id'    => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);
        \App\Models\Enrollment::create([
            'student_id'        => $this->student1->id,
            'school_year_id'    => $this->schoolYear->id,
            'grade_level'       => 'Grade 4',
            'enrollment_status' => 'enrolled',
        ]);

        $user2 = User::create([
            'name'       => 'Ana Ramos',
            'email'      => 'ana.ramos@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'student',
            'is_active'  => true,
        ]);

        $this->student2 = Student::create([
            'user_id'           => $user2->id,
            'student_number'    => '2026-0002',
            'lrn'               => '109876543211',
            'first_name'        => 'Ana',
            'last_name'         => 'Ramos',
            'grade_level'       => 'Grade 4',
            'school_year_id'    => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);
        \App\Models\Enrollment::create([
            'student_id'        => $this->student2->id,
            'school_year_id'    => $this->schoolYear->id,
            'grade_level'       => 'Grade 4',
            'enrollment_status' => 'enrolled',
        ]);
    }

    public function test_faculty_can_view_grade_management_with_three_terms_headers(): void
    {
        $response = $this->actingAs($this->teacher)
            ->get(route('teacher.grades.index', [
                'assignment_id' => $this->assignment->id,
                'grade_level'   => 'Grade 4',
            ]));

        $response->assertStatus(200);
        $response->assertSee('Subject');
        $response->assertSee('1st Term');
        $response->assertSee('2nd Term');
        $response->assertSee('3rd Term');
        $response->assertSee('Final Rating');
        $response->assertSee('(DepEd Average)');
        $response->assertDontSee('Quarter 4');
        $response->assertDontSee('Trimester');
    }

    public function test_faculty_can_access_deped_three_term_encoding_matrix_console(): void
    {
        $response = $this->actingAs($this->teacher)
            ->get(route('teacher.grades.encode', $this->assignment));

        $response->assertStatus(200);
        $response->assertSee('DepEd Form 138 / SF9 Encoding Console');
        $response->assertSee('SELECT GRADING TERM');
        $response->assertSee('Term 1');
        $response->assertSee('Term 2');
        $response->assertSee('Term 3');
        $response->assertDontSee('Raw Calculator');
        $response->assertDontSee('DepEd Raw Score Calculator');
        $response->assertSee('Juan');
        $response->assertSee('Ana');
    }

    public function test_faculty_cannot_encode_grades_for_an_unassigned_subject(): void
    {
        $otherTeacher = User::create([
            'name'       => 'Pedro Santos',
            'email'      => 'pedro.santos@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'teacher',
            'is_active'  => true,
        ]);

        $response = $this->actingAs($otherTeacher)
            ->get(route('teacher.grades.encode', $this->assignment));

        $response->assertStatus(403);
    }

    public function test_faculty_can_encode_single_term_and_rejects_term_four(): void
    {
        // Valid submission for Term 1
        $response = $this->actingAs($this->teacher)
            ->post(route('teacher.grades.store', $this->assignment), [
                'quarter' => 1,
                'grades'  => [
                    $this->student1->id => ['value' => 88],
                    $this->student2->id => ['value' => 92],
                ],
            ]);

        $response->assertRedirect(route('teacher.grades.encode', $this->assignment));
        $this->assertDatabaseHas('grades', [
            'student_id'  => $this->student1->id,
            'subject_id'  => $this->subject->id,
            'quarter'     => 1,
            'grade_value' => 88,
        ]);

        // Attempting to submit Quarter 4 should be rejected by validation (min:1, max:3)
        $invalidResponse = $this->actingAs($this->teacher)
            ->post(route('teacher.grades.store', $this->assignment), [
                'quarter' => 4,
                'grades'  => [
                    $this->student1->id => ['value' => 88],
                ],
            ]);

        $invalidResponse->assertSessionHasErrors('quarter');
    }

    public function test_faculty_can_encode_all_three_terms_simultaneously_in_matrix_mode(): void
    {
        $response = $this->actingAs($this->teacher)
            ->post(route('teacher.grades.store', $this->assignment), [
                'matrix' => '1',
                'grades' => [
                    $this->student1->id => [
                        1 => ['value' => 85],
                        2 => ['value' => 88],
                        3 => ['value' => 90],
                    ],
                    $this->student2->id => [
                        1 => ['value' => 91],
                        2 => ['value' => 94],
                        3 => ['value' => 95],
                    ],
                ],
            ]);

        $response->assertRedirect(route('teacher.grades.encode', $this->assignment));

        // Student 1 grades in DB
        $this->assertDatabaseHas('grades', ['student_id' => $this->student1->id, 'quarter' => 1, 'grade_value' => 85]);
        $this->assertDatabaseHas('grades', ['student_id' => $this->student1->id, 'quarter' => 2, 'grade_value' => 88]);
        $this->assertDatabaseHas('grades', ['student_id' => $this->student1->id, 'quarter' => 3, 'grade_value' => 90]);

        // Student 2 grades in DB
        $this->assertDatabaseHas('grades', ['student_id' => $this->student2->id, 'quarter' => 1, 'grade_value' => 91]);
        $this->assertDatabaseHas('grades', ['student_id' => $this->student2->id, 'quarter' => 2, 'grade_value' => 94]);
        $this->assertDatabaseHas('grades', ['student_id' => $this->student2->id, 'quarter' => 3, 'grade_value' => 95]);
    }

    public function test_faculty_can_encode_kindergarten_qualitative_ratings(): void
    {
        $kinderSubject = Subject::create([
            'name'        => 'Kindergarten Literacy & Numeracy',
            'code'        => 'KIND-LIT',
            'grade_level' => 'Kindergarten',
            'is_active'   => true,
        ]);

        $kinderAssignment = SubjectAssignment::create([
            'teacher_id'     => $this->teacher->id,
            'subject_id'     => $kinderSubject->id,
            'school_year_id' => $this->schoolYear->id,
            'grade_level'    => 'Kindergarten',
        ]);

        $kinderStudentUser = User::create([
            'name'       => 'Baby Santos',
            'email'      => 'baby.santos@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'student',
            'is_active'  => true,
        ]);

        $kinderStudent = Student::create([
            'user_id'           => $kinderStudentUser->id,
            'student_number'    => '2026-K001',
            'first_name'        => 'Baby',
            'last_name'         => 'Santos',
            'grade_level'       => 'Kindergarten',
            'school_year_id'    => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);
        \App\Models\Enrollment::create([
            'student_id'        => $kinderStudent->id,
            'school_year_id'    => $this->schoolYear->id,
            'grade_level'       => 'Kindergarten',
            'enrollment_status' => 'enrolled',
        ]);

        // Submit matrix of CO (3.00), DV (2.00), BG (1.00)
        $response = $this->actingAs($this->teacher)
            ->post(route('teacher.grades.store', $kinderAssignment), [
                'matrix' => '1',
                'grades' => [
                    $kinderStudent->id => [
                        1 => ['value' => 'CO'],
                        2 => ['value' => 'DV'],
                        3 => ['value' => 'BG'],
                    ],
                ],
            ]);

        $response->assertRedirect(route('teacher.grades.encode', $kinderAssignment));

        $this->assertDatabaseHas('grades', [
            'student_id'  => $kinderStudent->id,
            'subject_id'  => $kinderSubject->id,
            'quarter'     => 1,
            'grade_value' => 3.00,
        ]);
        $this->assertDatabaseHas('grades', [
            'student_id'  => $kinderStudent->id,
            'subject_id'  => $kinderSubject->id,
            'quarter'     => 2,
            'grade_value' => 2.00,
        ]);
        $this->assertDatabaseHas('grades', [
            'student_id'  => $kinderStudent->id,
            'subject_id'  => $kinderSubject->id,
            'quarter'     => 3,
            'grade_value' => 1.00,
        ]);
    }

    public function test_grades_import_handles_three_term_spreadsheets(): void
    {
        $students = collect([$this->student1, $this->student2]);
        $importer = new GradesImport($this->assignment, $students);

        $collection = new Collection([
            new Collection([
                'student_number' => $this->student1->student_number,
                'term_1'         => 86,
                'term_2'         => 89,
                'term_3'         => 92,
            ]),
            new Collection([
                'student_number' => $this->student2->student_number,
                't1'             => 78,
                't2'             => 82,
                't3'             => 85,
            ]),
        ]);

        $importer->collection($collection);

        $this->assertEquals(0, $importer->skippedCount);
        $this->assertEquals(6, $importer->updatedCount);

        $this->assertDatabaseHas('grades', [
            'student_id'  => $this->student1->id,
            'subject_id'  => $this->subject->id,
            'quarter'     => 1,
            'grade_value' => 86,
        ]);
        $this->assertDatabaseHas('grades', [
            'student_id'  => $this->student1->id,
            'subject_id'  => $this->subject->id,
            'quarter'     => 3,
            'grade_value' => 92,
        ]);
    }

    public function test_parent_dashboard_displays_three_term_breakdown(): void
    {
        // Encode 3 terms for student 1: 90, 92, 94 -> Avg: 92 (Outstanding)
        Grade::create([
            'student_id'     => $this->student1->id,
            'subject_id'     => $this->subject->id,
            'school_year_id' => $this->schoolYear->id,
            'quarter'        => 1,
            'grade_value'    => 90,
            'encoded_by'     => $this->teacher->id,
        ]);
        Grade::create([
            'student_id'     => $this->student1->id,
            'subject_id'     => $this->subject->id,
            'school_year_id' => $this->schoolYear->id,
            'quarter'        => 2,
            'grade_value'    => 92,
            'encoded_by'     => $this->teacher->id,
        ]);
        Grade::create([
            'student_id'     => $this->student1->id,
            'subject_id'     => $this->subject->id,
            'school_year_id' => $this->schoolYear->id,
            'quarter'        => 3,
            'grade_value'    => 94,
            'encoded_by'     => $this->teacher->id,
        ]);

        $parentUser = User::create([
            'name'       => 'Dela Cruz Parent',
            'email'      => 'parent.delacruz@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'parent',
            'is_active'  => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Maria',
            'last_name'  => 'Dela Cruz',
            'email'      => 'parent.delacruz@ccalipacity.edu.ph',
        ]);
        $parentRecord->students()->attach($this->student1->id, ['relationship' => 'Father']);

        $response = $this->actingAs($parentUser)
            ->get(route('parent.dashboard', ['student_id' => $this->student1->id]));

        $response->assertStatus(200);
        $response->assertSee('Term 1');
        $response->assertSee('Term 2');
        $response->assertSee('Term 3');
        $response->assertSee('Outstanding (90–100)');
    }

    public function test_science_example_three_terms_produces_exact_deped_average_final_grade(): void
    {
        $science = Subject::create([
            'name'        => 'Science 4',
            'code'        => 'SCI4',
            'grade_level' => 'Grade 4',
            'is_active'   => true,
        ]);

        $assignment = SubjectAssignment::create([
            'teacher_id'     => $this->teacher->id,
            'subject_id'     => $science->id,
            'school_year_id' => $this->schoolYear->id,
            'grade_level'    => 'Grade 4',
        ]);

        // Input 86, 84, 88 for Term 1, 2, 3
        $response = $this->actingAs($this->teacher)
            ->post(route('teacher.grades.store', $assignment), [
                'matrix' => '1',
                'grades' => [
                    $this->student1->id => [
                        1 => ['value' => 86],
                        2 => ['value' => 84],
                        3 => ['value' => 88],
                    ],
                ],
            ]);

        $response->assertRedirect(route('teacher.grades.encode', $assignment));

        // In Grade Management Index: (86 + 84 + 88) / 3 = 86
        $indexResponse = $this->actingAs($this->teacher)
            ->get(route('teacher.grades.index', [
                'assignment_id' => $assignment->id,
                'grade_level'   => 'Grade 4',
            ]));

        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('86');
        $indexResponse->assertSee('84');
        $indexResponse->assertSee('88');
        $indexResponse->assertSee('Very Satisfactory (VS)');

        // In SF9 Report Card for student 1:
        $sf9Response = $this->actingAs($this->student1->user)
            ->get(route('student.grades.index', ['school_year_id' => $this->schoolYear->id]));

        $sf9Response->assertStatus(200);
        $sf9Response->assertSee('Science');
        $sf9Response->assertSee('86');
        $sf9Response->assertSee('Passed');
    }

    public function test_batch_upload_from_encode_console_redirects_back_to_encode(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $csvContent = "student_number,student_name,term_1,term_2,term_3\n{$this->student1->student_number},Juan Dela Cruz,86,84,88\n";
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('grades.csv', $csvContent);

        $response = $this->actingAs($this->teacher)
            ->post(route('teacher.grades.import', $this->assignment), [
                'csv_file'    => $file,
                'from_encode' => '1',
            ]);

        $response->assertRedirect(route('teacher.grades.encode', $this->assignment));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('grades', [
            'student_id'  => $this->student1->id,
            'subject_id'  => $this->assignment->subject_id,
            'quarter'     => 1,
            'grade_value' => 86,
        ]);
        $this->assertDatabaseHas('grades', [
            'student_id'  => $this->student1->id,
            'subject_id'  => $this->assignment->subject_id,
            'quarter'     => 2,
            'grade_value' => 84,
        ]);
        $this->assertDatabaseHas('grades', [
            'student_id'  => $this->student1->id,
            'subject_id'  => $this->assignment->subject_id,
            'quarter'     => 3,
            'grade_value' => 88,
        ]);
    }

    public function test_teacher_assignment_creation_uses_three_terms_and_rejects_quarter_four(): void
    {
        // View create form
        $createView = $this->actingAs($this->teacher)
            ->get(route('teacher.assignments.create', ['class_id' => $this->assignment->id]));
        $createView->assertStatus(200);
        $createView->assertSee('1st Term');
        $createView->assertSee('2nd Term');
        $createView->assertSee('3rd Term');
        $createView->assertDontSee('4th Quarter');

        // Valid post for Term 2
        $response = $this->actingAs($this->teacher)
            ->post(route('teacher.assignments.store'), [
                'subject_assignment_id' => $this->assignment->id,
                'quarter'               => 2,
                'type'                  => 'assignment',
                'title'                 => 'Cell Biology Homework',
                'due_date'              => now()->addDays(5)->toDateTimeString(),
                'max_points'            => 100,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('assignments', [
            'subject_assignment_id' => $this->assignment->id,
            'quarter'               => 2,
            'title'                 => 'Cell Biology Homework',
        ]);

        // Attempting to post Term 4 should fail validation
        $invalidResponse = $this->actingAs($this->teacher)
            ->post(route('teacher.assignments.store'), [
                'subject_assignment_id' => $this->assignment->id,
                'quarter'               => 4,
                'type'                  => 'assignment',
                'title'                 => 'Invalid Term 4 Homework',
                'due_date'              => now()->addDays(5)->toDateTimeString(),
            ]);

        $invalidResponse->assertSessionHasErrors('quarter');
    }

    public function test_faculty_can_save_consolidated_sf9_matrix_via_ajax_and_receive_json(): void
    {
        $payload = [
            'matrix' => 1,
            'grades' => [
                $this->student1->id => [
                    1 => ['value' => 89],
                    2 => ['value' => 91],
                    3 => ['value' => 93],
                ],
                $this->student2->id => [
                    1 => ['value' => 88],
                    2 => ['value' => 88],
                    3 => ['value' => 88],
                ],
            ],
        ];

        $response = $this->actingAs($this->teacher)
            ->withHeaders([
                'Accept'           => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->postJson(route('teacher.grades.store', $this->assignment), $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success'   => true,
                'is_matrix' => true,
            ]);

        $this->assertDatabaseHas('grades', [
            'student_id'  => $this->student1->id,
            'subject_id'  => $this->assignment->subject_id,
            'quarter'     => 1,
            'grade_value' => 89,
            'encoded_by'  => $this->teacher->id,
        ]);

        $this->assertDatabaseHas('grades', [
            'student_id'  => $this->student1->id,
            'subject_id'  => $this->assignment->subject_id,
            'quarter'     => 3,
            'grade_value' => 93,
        ]);

        $this->assertDatabaseHas('grades', [
            'student_id'  => $this->student2->id,
            'subject_id'  => $this->assignment->subject_id,
            'quarter'     => 1,
            'grade_value' => 88,
        ]);
    }

    public function test_faculty_can_clear_grades_in_sf9_matrix_by_submitting_empty_values(): void
    {
        // Pre-create grade
        Grade::create([
            'student_id'     => $this->student1->id,
            'subject_id'     => $this->assignment->subject_id,
            'school_year_id' => $this->assignment->school_year_id,
            'quarter'        => 1,
            'grade_value'    => 85,
            'encoded_by'     => $this->teacher->id,
        ]);

        $this->assertDatabaseHas('grades', [
            'student_id'  => $this->student1->id,
            'quarter'     => 1,
            'grade_value' => 85,
        ]);

        $payload = [
            'matrix' => 1,
            'grades' => [
                $this->student1->id => [
                    1 => ['value' => ''],
                    2 => ['value' => 90],
                    3 => ['value' => null],
                ],
            ],
        ];

        $response = $this->actingAs($this->teacher)
            ->postJson(route('teacher.grades.store', $this->assignment), $payload);

        $response->assertStatus(200);

        // Quarter 1 was cleared
        $this->assertDatabaseMissing('grades', [
            'student_id' => $this->student1->id,
            'quarter'    => 1,
        ]);

        // Quarter 2 was saved
        $this->assertDatabaseHas('grades', [
            'student_id'  => $this->student1->id,
            'quarter'     => 2,
            'grade_value' => 90,
        ]);
    }

    public function test_sf9_view_renders_manual_input_fields_and_direct_final_rating(): void
    {
        $response = $this->actingAs($this->teacher)
            ->get(route('teacher.grades.index', [
                'assignment_id' => $this->assignment->id,
                'tab'           => 'sf9',
            ]));

        $response->assertStatus(200);
        $response->assertSee('sf9-grade-input');
        $response->assertSee('sf9-final-direct-input');
        $response->assertSee('btnSaveConsolidatedSF9');
        $response->assertSee('sf9SaveStatusPill');
    }
}
