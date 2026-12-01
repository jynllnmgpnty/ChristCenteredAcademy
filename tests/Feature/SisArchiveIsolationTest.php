<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\FeeStructure;
use App\Models\Grade;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SisArchiveIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $teacher;
    private SchoolYear $pastYear;
    private SchoolYear $activeYear;
    private Subject $subject;
    private SubjectAssignment $assignment;
    private Student $activeStudent;
    private Student $pastStudent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'       => 'Admin User',
            'first_name' => 'Admin',
            'last_name'  => 'User',
            'email'      => 'admin@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);

        $this->teacher = User::create([
            'name'       => 'Teacher Jane',
            'first_name' => 'Jane',
            'last_name'  => 'Doe',
            'email'      => 'jane.doe@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'teacher',
            'is_active'  => true,
        ]);

        $this->pastYear = SchoolYear::create([
            'name'       => '2025-2026',
            'start_date' => '2025-08-01',
            'end_date'   => '2026-05-31',
            'is_current' => false,
        ]);

        $this->activeYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $this->subject = Subject::create([
            'name'        => 'English 4',
            'code'        => 'ENG-4',
            'grade_level' => 'Grade 4',
            'is_subject'  => true,
        ]);

        $this->assignment = SubjectAssignment::create([
            'teacher_id'     => $this->teacher->id,
            'subject_id'     => $this->subject->id,
            'grade_level'    => 'Grade 4',
            'school_year_id' => $this->activeYear->id,
        ]);

        // Student 1: Enrolled in active year Grade 4
        $this->activeStudent = Student::create([
            'student_number'    => '26-0001',
            'first_name'        => 'Active',
            'last_name'         => 'Student',
            'grade_level'       => 'Grade 4',
            'school_year_id'    => $this->activeYear->id,
            'payment_scheme'    => 'installment',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id'        => $this->activeStudent->id,
            'school_year_id'    => $this->activeYear->id,
            'grade_level'       => 'Grade 4',
            'enrollment_status' => 'enrolled',
        ]);

        // Student 2: Left in Grade 4 during past year (not enrolled in active year)
        $this->pastStudent = Student::create([
            'student_number'    => '25-9999',
            'first_name'        => 'Past',
            'last_name'         => 'Student',
            'grade_level'       => 'Grade 4',
            'school_year_id'    => $this->pastYear->id,
            'payment_scheme'    => 'installment',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id'        => $this->pastStudent->id,
            'school_year_id'    => $this->pastYear->id,
            'grade_level'       => 'Grade 4',
            'enrollment_status' => 'enrolled',
        ]);
    }

    public function test_past_year_student_does_not_leak_into_active_year_teacher_grading(): void
    {
        $response = $this->actingAs($this->teacher)
            ->get(route('teacher.grades.encode', $this->assignment));

        $response->assertOk();
        $response->assertSee('Student, Active');
        $response->assertDontSee('Student, Past');
    }

    public function test_past_year_student_does_not_leak_into_active_year_daily_attendance(): void
    {
        $response = $this->actingAs($this->teacher)
            ->get(route('teacher.attendance.index', ['grade_level' => 'Grade 4']));

        $response->assertOk();
        $response->assertSee('Student, Active');
        $response->assertDontSee('Student, Past');
    }

    public function test_active_year_promoted_student_can_be_graded_without_anti_idor_block(): void
    {
        $response = $this->actingAs($this->teacher)
            ->post(route('teacher.grades.saveClassRecord', $this->assignment), [
                'quarter'     => 1,
                'preset'      => 'g1-6-core',
                'transmute'   => 'adjusted',
                'components'  => [
                    'written_work' => ['weight' => 40, 'columns' => []],
                ],
                'term_grades' => [
                    $this->activeStudent->id => 88.5,
                ],
            ]);

        $response->assertRedirect(route('teacher.grades.encode', ['assignment' => $this->assignment, 'quarter' => 1]));
        $this->assertDatabaseHas('grades', [
            'student_id'     => $this->activeStudent->id,
            'school_year_id' => $this->activeYear->id,
            'grade_value'    => 88.5,
        ]);
    }

    public function test_student_grade_card_is_not_locked_by_prior_year_fee_when_current_year_is_clear(): void
    {
        // Link user account to active student
        $studentUser = User::create([
            'name'       => 'Active Student',
            'first_name' => 'Active',
            'last_name'  => 'Student',
            'email'      => 'student@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'student',
            'is_active'  => true,
            'student_id_number' => '26-0001',
        ]);
        $this->activeStudent->update(['user_id' => $studentUser->id]);

        // Prior year fee structure and unpaid fee
        $pastFeeStructure = FeeStructure::create([
            'name'           => 'Tuition 2025',
            'grade_level'    => 'Grade 3',
            'school_year_id' => $this->pastYear->id,
            'amount'         => 15000,
            'fee_type'       => 'tuition',
        ]);

        StudentFee::create([
            'student_id'       => $this->activeStudent->id,
            'fee_structure_id' => $pastFeeStructure->id,
            'school_year_id'   => $this->pastYear->id,
            'total_amount'     => 15000,
            'amount_paid'      => 0,
            'balance'          => 15000,
            'status'           => 'unpaid',
        ]);

        // In the active year, the student is fully clear (balance = 0)
        $activeFeeStructure = FeeStructure::create([
            'name'           => 'Tuition 2026',
            'grade_level'    => 'Grade 4',
            'school_year_id' => $this->activeYear->id,
            'amount'         => 16000,
            'fee_type'       => 'tuition',
        ]);

        StudentFee::create([
            'student_id'       => $this->activeStudent->id,
            'fee_structure_id' => $activeFeeStructure->id,
            'school_year_id'   => $this->activeYear->id,
            'total_amount'     => 16000,
            'amount_paid'      => 16000,
            'balance'          => 0,
            'status'           => 'paid',
        ]);

        $response = $this->actingAs($studentUser)
            ->get(route('student.grades.index', ['school_year_id' => $this->activeYear->id]));

        $response->assertOk();
        // Should render grades index rather than locked view
        $response->assertViewIs('student.grades.index');
    }

    public function test_active_student_with_past_archived_enrollment_is_visible_in_cashier_all_years(): void
    {
        // Add past archived enrollment to active student (e.g. gap year in Kinder)
        Enrollment::create([
            'student_id'        => $this->activeStudent->id,
            'school_year_id'    => $this->pastYear->id,
            'grade_level'       => 'Grade 3',
            'enrollment_status' => 'archived',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.payments.create', ['school_year_id' => 'all']));

        $response->assertOk();
        $response->assertSee('Active Student');
    }

    public function test_sis_kinder_filter_includes_both_kinder_and_kindergarten_enrollments(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            $s = Student::create([
                'student_number'    => "2026-K{$i}",
                'first_name'        => "Kinder{$i}",
                'last_name'         => 'Learner',
                'grade_level'       => 'Kinder',
                'school_year_id'    => $this->activeYear->id,
                'enrollment_status' => 'enrolled',
            ]);
            Enrollment::create([
                'student_id'        => $s->id,
                'school_year_id'    => $this->activeYear->id,
                'grade_level'       => 'Kinder',
                'enrollment_status' => 'enrolled',
            ]);
        }

        for ($i = 5; $i <= 9; $i++) {
            $s = Student::create([
                'student_number'    => "2026-K{$i}",
                'first_name'        => "Kinder{$i}",
                'last_name'         => 'Learner',
                'grade_level'       => 'Kindergarten',
                'school_year_id'    => $this->activeYear->id,
                'enrollment_status' => 'enrolled',
            ]);
            Enrollment::create([
                'student_id'        => $s->id,
                'school_year_id'    => $this->activeYear->id,
                'grade_level'       => 'Kindergarten',
                'enrollment_status' => 'enrolled',
            ]);
        }

        $response = $this->actingAs($this->admin)
            ->get(route('admin.students.index', [
                'school_year_id' => $this->activeYear->id,
                'grade_level'    => 'Kinder',
            ]));

        $response->assertOk();
        $counts = $response->viewData('counts');
        $this->assertSame(9, $counts['all']);
    }

    public function test_preferred_enrollment_prioritizes_active_year_when_past_year_has_higher_id(): void
    {
        $laterCreatedPastYear = SchoolYear::create([
            'name'       => '2024-2025',
            'start_date' => '2024-06-01',
            'end_date'   => '2025-03-31',
            'is_current' => false,
        ]);

        // Ensure the past year has a higher numeric ID than the active year
        $this->assertGreaterThan($this->activeYear->id, $laterCreatedPastYear->id);

        Enrollment::create([
            'student_id'        => $this->activeStudent->id,
            'school_year_id'    => $laterCreatedPastYear->id,
            'grade_level'       => 'Grade 2',
            'enrollment_status' => 'enrolled',
        ]);

        $student = Student::with('enrollments.schoolYear')->find($this->activeStudent->id);
        $preferred = $student->preferredEnrollment();

        $this->assertNotNull($preferred);
        $this->assertSame($this->activeYear->id, (int) $preferred->school_year_id);
        $this->assertSame('Grade 4', $preferred->grade_level);
    }

    public function test_parent_phone_filters_excel_hash_artifacts_and_harmonizer_recovers_real_phone(): void
    {
        // 1. Create a parent record with corrupted Excel hash artifacts
        $parent = \App\Models\ParentRecord::create([
            'first_name' => 'Kleina',
            'last_name'  => 'Mercado',
            'email'      => 'kleina@example.com',
            'phone'      => str_repeat('#', 50),
        ]);

        // Model accessor filters out hashes automatically
        $this->assertNull($parent->phone);

        // Explicitly put hashes in database column directly to test harmonizer recovery
        \Illuminate\Support\Facades\DB::table('parents')->where('id', $parent->id)->update([
            'phone' => str_repeat('#', 50),
        ]);

        // Link student with valid contact info
        $this->activeStudent->update(['guardian_phone' => '09278932208']);
        $parent->students()->attach($this->activeStudent->id, ['relationship' => 'Mother']);

        // Run the harmonizer command
        \Illuminate\Support\Facades\Artisan::call('cca:sync-archive-statuses');

        $parent->refresh();
        $this->assertSame('09278932208', $parent->phone);
    }
}
