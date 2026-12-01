<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use App\Models\Grade;
use App\Models\StudentFee;
use App\Models\FeeStructure;
use App\Models\Subject;
use App\Models\ParentRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Database\UniqueConstraintViolationException;
use Tests\TestCase;

class StudentEnrollmentHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $sy2022;
    private SchoolYear $sy2023;
    private SchoolYear $syCurrent;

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

        $this->sy2022 = SchoolYear::create([
            'name'       => '2022-2023',
            'start_date' => '2022-08-01',
            'end_date'   => '2023-05-31',
            'is_current' => false,
        ]);

        $this->sy2023 = SchoolYear::create([
            'name'       => '2023-2024',
            'start_date' => '2023-08-01',
            'end_date'   => '2024-05-31',
            'is_current' => false,
        ]);

        $this->syCurrent = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);
    }

    /**
     * Test 1: Re-enrollment in a new academic year preserves previous year's record.
     */
    public function test_import_student_in_new_year_preserves_previous_year_enrollment_and_maintains_single_profile(): void
    {
        // 1. Import Student into 2022-2023 as Grade 1
        $csv1 = implode("\n", [
            'student_number,first_name,last_name,grade_level,academic_year,payment_scheme',
            '22-001,Lucas,Velasco,Grade 1,2022-2023,installment',
        ]);
        $file1 = UploadedFile::fake()->createWithContent('sy2022.csv', $csv1);
        $this->actingAs($this->admin)->post(route('admin.students.import.process'), ['import_file' => $file1]);

        // 2. Import same Student into 2023-2024 as Grade 2
        $csv2 = implode("\n", [
            'student_number,first_name,last_name,grade_level,academic_year,payment_scheme',
            '22-001,Lucas,Velasco,Grade 2,2023-2024,installment',
        ]);
        $file2 = UploadedFile::fake()->createWithContent('sy2023.csv', $csv2);
        $this->actingAs($this->admin)->post(route('admin.students.import.process'), ['import_file' => $file2]);

        // Verification: Exactly 1 permanent student profile
        $this->assertEquals(1, Student::where('student_number', '22-001')->count());
        $student = Student::where('student_number', '22-001')->first();

        // Verification: Exactly 2 enrollment records
        $enrollments = Enrollment::where('student_id', $student->id)->orderBy('school_year_id')->get();
        $this->assertCount(2, $enrollments);

        $enrollment2022 = $enrollments->firstWhere('school_year_id', $this->sy2022->id);
        $this->assertNotNull($enrollment2022);
        $this->assertEquals('Grade 1', $enrollment2022->grade_level);

        $enrollment2023 = $enrollments->firstWhere('school_year_id', $this->sy2023->id);
        $this->assertNotNull($enrollment2023);
        $this->assertEquals('Grade 2', $enrollment2023->grade_level);

        // Verification: Student appears in both academic year directory filters
        $resp2022 = $this->actingAs($this->admin)->get(route('admin.students.index', ['school_year_id' => $this->sy2022->id]));
        $resp2022->assertOk();
        $resp2022->assertSee('Velasco, Lucas');

        $resp2023 = $this->actingAs($this->admin)->get(route('admin.students.index', ['school_year_id' => $this->sy2023->id]));
        $resp2023->assertOk();
        $resp2023->assertSee('Velasco, Lucas');
    }

    /**
     * Test 2: Re-importing the exact same file does not create duplicate profiles or enrollments.
     */
    public function test_reimporting_same_file_is_idempotent(): void
    {
        $csv = implode("\n", [
            'student_number,first_name,last_name,grade_level,academic_year',
            '23-005,Hannah,Montes,Grade 3,2023-2024',
        ]);
        $fileA = UploadedFile::fake()->createWithContent('import_a.csv', $csv);
        $fileB = UploadedFile::fake()->createWithContent('import_b.csv', $csv);

        $this->actingAs($this->admin)->post(route('admin.students.import.process'), ['import_file' => $fileA]);
        $this->actingAs($this->admin)->post(route('admin.students.import.process'), ['import_file' => $fileB]);

        $this->assertEquals(1, Student::where('student_number', '23-005')->count());
        $student = Student::where('student_number', '23-005')->first();
        $this->assertEquals(1, Enrollment::where('student_id', $student->id)->where('school_year_id', $this->sy2023->id)->count());
    }

    /**
     * Test 3: Historical counts vs total unique learners across all time.
     */
    public function test_historical_enrollment_counts_are_scoped_per_academic_year(): void
    {
        // Student 1 enrolled in 2022-2023 and 2023-2024
        $s1 = Student::create([
            'student_number' => 'S-01',
            'first_name'     => 'Alice',
            'last_name'      => 'Tan',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->sy2023->id,
            'payment_scheme' => 'installment',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create(['student_id' => $s1->id, 'school_year_id' => $this->sy2022->id, 'grade_level' => 'Kinder', 'enrollment_status' => 'enrolled']);
        Enrollment::create(['student_id' => $s1->id, 'school_year_id' => $this->sy2023->id, 'grade_level' => 'Grade 1', 'enrollment_status' => 'enrolled']);

        // Student 2 enrolled ONLY in 2022-2023
        $s2 = Student::create([
            'student_number' => 'S-02',
            'first_name'     => 'Bob',
            'last_name'      => 'Ong',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->sy2022->id,
            'payment_scheme' => 'installment',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create(['student_id' => $s2->id, 'school_year_id' => $this->sy2022->id, 'grade_level' => 'Grade 1', 'enrollment_status' => 'enrolled']);

        // Student 3 enrolled ONLY in 2023-2024
        $s3 = Student::create([
            'student_number' => 'S-03',
            'first_name'     => 'Charlie',
            'last_name'      => 'Puth',
            'grade_level'    => 'Grade 2',
            'school_year_id' => $this->sy2023->id,
            'payment_scheme' => 'installment',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create(['student_id' => $s3->id, 'school_year_id' => $this->sy2023->id, 'grade_level' => 'Grade 2', 'enrollment_status' => 'enrolled']);

        // Check counts:
        // 2022-2023: Alice + Bob = 2
        $this->assertEquals(2, Enrollment::where('school_year_id', $this->sy2022->id)->where('enrollment_status', 'enrolled')->count());

        // 2023-2024: Alice + Charlie = 2
        $this->assertEquals(2, Enrollment::where('school_year_id', $this->sy2023->id)->where('enrollment_status', 'enrolled')->count());

        // Total unique students across all time = 3
        $this->assertEquals(3, Student::count());
    }

    /**
     * Test 4: Only current active year registrations require account activation; past years are historical.
     */
    public function test_only_current_year_registered_accounts_need_activation(): void
    {
        // 1. Historical Student in 2022-2023 (credentials not sent)
        $histStudent = Student::create([
            'student_number'      => 'HIST-01',
            'first_name'          => 'Historical',
            'last_name'           => 'Learner',
            'grade_level'         => 'Grade 5',
            'school_year_id'      => $this->sy2022->id,
            'payment_scheme'      => 'installment',
            'enrollment_status'   => 'enrolled',
            'credentials_sent_at' => null,
        ]);
        Enrollment::create([
            'student_id'        => $histStudent->id,
            'school_year_id'    => $this->sy2022->id,
            'grade_level'       => 'Grade 5',
            'enrollment_status' => 'enrolled',
        ]);

        // 2. Current Year Student in 2026-2027 (credentials not sent)
        $currStudent = Student::create([
            'student_number'      => 'CURR-01',
            'first_name'          => 'Current',
            'last_name'           => 'Learner',
            'grade_level'         => 'Grade 1',
            'school_year_id'      => $this->syCurrent->id,
            'payment_scheme'      => 'installment',
            'enrollment_status'   => 'enrolled',
            'credentials_sent_at' => null,
        ]);
        Enrollment::create([
            'student_id'        => $currStudent->id,
            'school_year_id'    => $this->syCurrent->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
        ]);

        // When viewing Registration Hub for Current School Year (default):
        $responseCurrent = $this->actingAs($this->admin)->get(route('admin.registration.index'));
        $responseCurrent->assertOk();
        $responseCurrent->assertViewHas('isCurrentSchoolYear', true);
        $responseCurrent->assertViewHas('pendingActivationCount', 1);
        $responseCurrent->assertSee('CURR-01');

        // When viewing Registration Hub filtered by historical 2022-2023:
        $responseHist = $this->actingAs($this->admin)->get(route('admin.registration.index', ['school_year_id' => $this->sy2022->id]));
        $responseHist->assertOk();
        $responseHist->assertViewHas('isCurrentSchoolYear', false);
        // Past year is historical; pending activation count must be 0!
        $responseHist->assertViewHas('pendingActivationCount', 0);
        $responseHist->assertSee('Viewing Historical Academic Year');
    }

    /**
     * Test 5: Composite unique constraint in enrollments table prevents duplicate enrollment in same year.
     */
    public function test_enrollments_table_composite_unique_constraint_blocks_duplicates(): void
    {
        $student = Student::create([
            'student_number' => 'UNIQ-01',
            'first_name'     => 'Dan',
            'last_name'      => 'Brown',
            'grade_level'    => 'Grade 4',
            'school_year_id' => $this->syCurrent->id,
            'payment_scheme' => 'installment',
        ]);

        Enrollment::create([
            'student_id'     => $student->id,
            'school_year_id' => $this->syCurrent->id,
            'grade_level'    => 'Grade 4',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        // Attempt duplicate insertion
        Enrollment::create([
            'student_id'     => $student->id,
            'school_year_id' => $this->syCurrent->id,
            'grade_level'    => 'Grade 4',
        ]);
    }

    /**
     * Test 6: Dependent modules (grades, fees, parent links) remain intact.
     */
    public function test_dependent_records_remain_attached_to_student(): void
    {
        $student = Student::create([
            'student_number' => 'DEP-01',
            'first_name'     => 'Emma',
            'last_name'      => 'Watson',
            'grade_level'    => 'Grade 6',
            'school_year_id' => $this->sy2022->id,
            'payment_scheme' => 'installment',
        ]);

        // Link parent
        $parent = ParentRecord::create([
            'first_name' => 'Chris',
            'last_name'  => 'Watson',
            'phone'      => '09171112222',
        ]);
        $student->parents()->attach($parent->id, ['relationship' => 'Father']);

        // Add grade in 2022-2023
        $subject = Subject::create(['code' => 'ENG6', 'name' => 'English 6', 'grade_level' => 'Grade 6']);
        Grade::create([
            'student_id'     => $student->id,
            'subject_id'     => $subject->id,
            'school_year_id' => $this->sy2022->id,
            'quarter'        => 'Q1',
            'grade_value'    => 92.5,
            'encoded_by'     => $this->admin->id,
        ]);

        // Enroll Emma in 2023-2024
        Enrollment::create([
            'student_id'     => $student->id,
            'school_year_id' => $this->sy2023->id,
            'grade_level'    => 'Grade 7',
        ]);

        // Verify relationships
        $this->assertCount(1, $student->parents);
        $this->assertEquals('Chris', $student->parents->first()->first_name);

        $this->assertCount(1, $student->grades);
        $this->assertEquals(92.5, $student->grades->first()->grade_value);
        $this->assertEquals($this->sy2022->id, $student->grades->first()->school_year_id);
    }

    /**
     * Test Scenario 7: Academic Year Management counter pills dynamically reflect enrollments
     */
    public function test_academic_year_counter_pills_dynamically_reflect_enrolled_students(): void
    {
        $studentA = Student::create([
            'student_number' => 'CCA-2022-001',
            'first_name'     => 'Alice',
            'last_name'      => 'Guo',
            'school_year_id' => $this->sy2023->id, // Student current pointer moved to 2023
            'grade_level'    => 'Grade 2',
        ]);

        $studentB = Student::create([
            'student_number' => 'CCA-2022-002',
            'first_name'     => 'Bob',
            'last_name'      => 'Lee',
            'school_year_id' => $this->sy2022->id,
            'grade_level'    => 'Grade 1',
        ]);

        // Alice was enrolled in both 2022-2023 and 2023-2024
        Enrollment::create([
            'student_id'     => $studentA->id,
            'school_year_id' => $this->sy2022->id,
            'grade_level'    => 'Grade 1',
        ]);
        Enrollment::create([
            'student_id'     => $studentA->id,
            'school_year_id' => $this->sy2023->id,
            'grade_level'    => 'Grade 2',
        ]);

        // Bob was enrolled only in 2022-2023
        Enrollment::create([
            'student_id'     => $studentB->id,
            'school_year_id' => $this->sy2022->id,
            'grade_level'    => 'Grade 1',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.school-years.index'));
        $response->assertOk();

        // 2022-2023 should show 2 Students (Alice and Bob)
        // 2023-2024 should show 1 Students (Alice)
        // 2026-2027 should show 0 Students
        $viewData = $response->viewData('schoolYears');
        $sy2022Data = $viewData->firstWhere('id', $this->sy2022->id);
        $sy2023Data = $viewData->firstWhere('id', $this->sy2023->id);
        $syCurrentData = $viewData->firstWhere('id', $this->syCurrent->id);

        $this->assertEquals(2, $sy2022Data->students_count);
        $this->assertEquals(1, $sy2023Data->students_count);
        $this->assertEquals(0, $syCurrentData->students_count);

        $response->assertSee('2 Students');
        $response->assertSee('1 Students');
        $response->assertSee('0 Students');
    }

    /**
     * Test 8: Activate button is disabled for past data in Student Directory & Show view, and backend blocks it.
     */
    public function test_activate_button_is_disabled_for_past_data_in_sis_directory_and_show(): void
    {
        // Current active student
        $currentStudent = Student::create([
            'student_number'    => 'CURR-99',
            'first_name'        => 'CurrentChild',
            'last_name'         => 'Active',
            'grade_level'       => 'Grade 3',
            'school_year_id'    => $this->syCurrent->id,
            'guardian_name'     => 'Parent Active',
            'guardian_email'    => 'active.parent@gmail.com',
            'guardian_relationship' => 'Mother',
            'credentials_sent_at' => null,
        ]);

        // Past historical student
        $pastStudent = Student::create([
            'student_number'    => 'PAST-99',
            'first_name'        => 'HistoricalChild',
            'last_name'         => 'Archived',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->sy2022->id,
            'guardian_name'     => 'Parent Past',
            'guardian_email'    => 'past.parent@gmail.com',
            'guardian_relationship' => 'Father',
            'credentials_sent_at' => null,
        ]);

        // When viewing Student Directory for past year, past student shows disabled "Archived" badge
        $respPastDir = $this->actingAs($this->admin)->get(route('admin.students.index', ['school_year_id' => $this->sy2022->id]));
        $respPastDir->assertOk();
        $respPastDir->assertSee('Archived');

        // When viewing student show page for past student, activation button is disabled
        $respPastShow = $this->actingAs($this->admin)->get(route('admin.students.show', $pastStudent));
        $respPastShow->assertOk();
        $respPastShow->assertSee('Past Data (Activation Disabled)');

        // When attempting to send POST to activate past student, backend rejects it
        $respActivateAttempt = $this->actingAs($this->admin)->post(route('admin.registration.activate-dual'), [
            'student_id'   => $pastStudent->id,
            'relationship' => 'Father',
        ]);
        $respActivateAttempt->assertSessionHas('error');
        $this->assertFalse($pastStudent->fresh()->isActivated());
    }

    /**
     * Test 9: Installment chip is removed and pending activation chip excludes historical students when all academic years is filtered.
     */
    public function test_installment_chip_removed_and_pending_chip_excludes_historical_students_when_all_academic_years_filtered(): void
    {
        // 1. Current student awaiting activation
        $currentPending = Student::create([
            'student_number'    => 'CURR-PENDING-01',
            'first_name'        => 'CurrentPending',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 2',
            'school_year_id'    => $this->syCurrent->id,
            'credentials_sent_at' => null,
        ]);
        Enrollment::create([
            'student_id'        => $currentPending->id,
            'school_year_id'    => $this->syCurrent->id,
            'grade_level'       => 'Grade 2',
            'enrollment_status' => 'enrolled',
        ]);

        // 2. Current student already activated
        $currentActive = Student::create([
            'student_number'    => 'CURR-ACTIVE-01',
            'first_name'        => 'CurrentActive',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 2',
            'school_year_id'    => $this->syCurrent->id,
            'credentials_sent_at' => now(),
        ]);
        Enrollment::create([
            'student_id'        => $currentActive->id,
            'school_year_id'    => $this->syCurrent->id,
            'grade_level'       => 'Grade 2',
            'enrollment_status' => 'enrolled',
        ]);

        // 3. Past student from 2022-2023 with null credentials (historical, cannot be activated)
        $pastStudent = Student::create([
            'student_number'    => 'PAST-HIST-01',
            'first_name'        => 'PastHistorical',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->sy2022->id,
            'credentials_sent_at' => null,
        ]);
        Enrollment::create([
            'student_id'        => $pastStudent->id,
            'school_year_id'    => $this->sy2022->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
        ]);

        // Verify "Installment Plan" chip is removed from the directory chips bar
        $response = $this->actingAs($this->admin)->get(route('admin.students.index'));
        $response->assertOk();
        $response->assertDontSee('Installment Plan');

        // When viewing with All Academic Years (school_year_id=all)
        $allYearsResponse = $this->actingAs($this->admin)->get(route('admin.students.index', ['school_year_id' => 'all']));
        $allYearsResponse->assertOk();
        $allYearsResponse->assertDontSee('Installment Plan');

        // View pending activation filter with All Academic Years
        $pendingFilterResponse = $this->actingAs($this->admin)->get(route('admin.students.index', [
            'school_year_id' => 'all',
            'status_filter'  => 'pending',
        ]));
        $pendingFilterResponse->assertOk();
        // Must show the current-year pending student
        $pendingFilterResponse->assertSee('CURR-PENDING-01');
        // Must NOT show the already activated student
        $pendingFilterResponse->assertDontSee('CURR-ACTIVE-01');
        // Must NOT show the historical past-year student
        $pendingFilterResponse->assertDontSee('PAST-HIST-01');

        // When viewing a historical year directly, pending activation count must be 0
        $historicalPendingResponse = $this->actingAs($this->admin)->get(route('admin.students.index', [
            'school_year_id' => $this->sy2022->id,
            'status_filter'  => 'pending',
        ]));
        $historicalPendingResponse->assertOk();
        $historicalPendingResponse->assertDontSee('PAST-HIST-01');
    }
}

