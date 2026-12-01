<?php

namespace Tests\Feature\Admin;

use App\Mail\DualAccountActivationMail;
use App\Models\Enrollment;
use App\Models\FeeStructure;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EnrollmentActivationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $pastSy;
    private SchoolYear $activeSy;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->admin = User::create([
            'name'       => 'System Admin',
            'first_name' => 'System',
            'last_name'  => 'Admin',
            'email'      => 'admin@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);

        $this->pastSy = SchoolYear::create([
            'name'       => '2025-2026',
            'start_date' => '2025-08-01',
            'end_date'   => '2026-05-31',
            'is_current' => false,
        ]);

        $this->activeSy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);
    }

    public function test_new_unactivated_student_in_active_year_starts_as_enrolled_with_portal_pending_invite(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.students.store'), [
            'first_name'            => 'Lucas',
            'last_name'             => 'Reyes',
            'student_number'        => '2026-1001',
            'grade_level'           => 'Grade 1',
            'enrollment_status'     => 'enrolled',
            'payment_scheme'        => 'installment',
            'school_year_id'        => $this->activeSy->id,
            'guardian_name'         => 'Elena Reyes',
            'guardian_email'        => 'elena.reyes@gmail.com',
            'guardian_relationship' => 'Mother',
        ]);

        $response->assertRedirect(route('admin.registration.index', ['search' => '2026-1001']));

        $student = Student::where('student_number', '2026-1001')->firstOrFail();
        $this->assertNull($student->credentials_sent_at);
        $this->assertFalse($student->isActivated());
        $this->assertEquals('pending_invite', $student->portal_status);
        $this->assertEquals('enrolled', $student->enrollment_status);

        $enrollment = Enrollment::where('student_id', $student->id)
            ->where('school_year_id', $this->activeSy->id)
            ->firstOrFail();
        $this->assertEquals('enrolled', $enrollment->enrollment_status);
    }

    public function test_activating_and_sending_credentials_automatically_switches_student_to_enrolled_and_assesses_fees(): void
    {
        FeeStructure::create([
            'name'           => 'Grade 1 Tuition',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->activeSy->id,
            'amount'         => 18000.00,
            'fee_type'       => 'Tuition',
            'is_active'      => true,
        ]);

        $this->actingAs($this->admin)->post(route('admin.students.store'), [
            'first_name'            => 'Sofia',
            'last_name'             => 'Cruz',
            'student_number'        => '2026-1002',
            'grade_level'           => 'Grade 1',
            'payment_scheme'        => 'installment',
            'school_year_id'        => $this->activeSy->id,
            'guardian_name'         => 'Maria Cruz',
            'guardian_email'        => 'maria.cruz@gmail.com',
            'guardian_relationship' => 'Mother',
        ]);

        $student = Student::where('student_number', '2026-1002')->firstOrFail();
        $this->assertEquals('enrolled', $student->enrollment_status);
        $this->assertFalse($student->isActivated());

        // Trigger Activate & Send Credentials
        $actResponse = $this->actingAs($this->admin)->post(route('admin.registration.activate-dual'), [
            'student_id'       => $student->id,
            'parent_selection' => 'from_sis',
            'relationship'     => 'Mother',
        ]);

        $actResponse->assertRedirect();
        $actResponse->assertSessionHas('success');

        $student->refresh();
        $this->assertTrue($student->isActivated());
        $this->assertNotNull($student->credentials_sent_at);
        $this->assertEquals('enrolled', $student->enrollment_status);
        $this->assertEquals('active', $student->portal_status);

        $enrollment = Enrollment::where('student_id', $student->id)
            ->where('school_year_id', $this->activeSy->id)
            ->firstOrFail();
        $this->assertEquals('enrolled', $enrollment->enrollment_status);

        // Verify fee assessment ran automatically upon enrollment/activation
        $this->assertEquals(1, StudentFee::where('student_id', $student->id)->count());
        Mail::assertSent(DualAccountActivationMail::class);
    }

    public function test_bulk_activation_automatically_switches_all_selected_students_to_enrolled(): void
    {
        $s1 = Student::create([
            'student_number'        => '2026-1003',
            'first_name'            => 'Liam',
            'last_name'             => 'Santos',
            'grade_level'           => 'Grade 2',
            'enrollment_status'     => 'pending',
            'payment_scheme'        => 'installment',
            'school_year_id'        => $this->activeSy->id,
            'guardian_name'         => 'Parent Santos',
            'guardian_email'        => 'parent.santos@gmail.com',
            'guardian_relationship' => 'Father',
            'credentials_sent_at'   => null,
        ]);

        Enrollment::create([
            'student_id'        => $s1->id,
            'school_year_id'    => $this->activeSy->id,
            'grade_level'       => 'Grade 2',
            'enrollment_status' => 'pending',
            'payment_scheme'    => 'installment',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.registration.activate-dual-bulk'), [
            'student_ids' => [$s1->id],
        ]);

        $response->assertRedirect();
        $s1->refresh();

        $this->assertTrue($s1->isActivated());
        $this->assertEquals('enrolled', $s1->enrollment_status);
        $this->assertEquals(
            'enrolled',
            Enrollment::where('student_id', $s1->id)->where('school_year_id', $this->activeSy->id)->value('enrollment_status')
        );
    }

    public function test_returning_activated_student_keeps_credentials_and_automatically_switches_to_enrolled_in_next_grade(): void
    {
        // Juan was activated in Grade 1 (SY 2025-2026) with his own password
        $juanPasswordHash = Hash::make('JuanExistingPass123!');
        $juanUser = User::create([
            'name'                 => 'Juan Dela Cruz',
            'first_name'           => 'Juan',
            'last_name'            => 'Dela Cruz',
            'student_id_number'    => '2025-0001',
            'role'                 => 'student',
            'password'             => $juanPasswordHash,
            'must_change_password' => false,
            'is_active'            => true,
        ]);

        $juan = Student::create([
            'user_id'             => $juanUser->id,
            'student_number'      => '2025-0001',
            'first_name'          => 'Juan',
            'last_name'           => 'Dela Cruz',
            'grade_level'         => 'Grade 1',
            'enrollment_status'   => 'enrolled',
            'payment_scheme'      => 'installment',
            'school_year_id'      => $this->pastSy->id,
            'credentials_sent_at' => now()->subYear(),
        ]);

        Enrollment::create([
            'student_id'        => $juan->id,
            'school_year_id'    => $this->pastSy->id,
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        FeeStructure::create([
            'name'           => 'Grade 2 Tuition',
            'grade_level'    => 'Grade 2',
            'school_year_id' => $this->activeSy->id,
            'amount'         => 19500.00,
            'fee_type'       => 'Tuition',
            'is_active'      => true,
        ]);

        // Now Juan re-enrolls for Grade 2 in the new active SY (2026-2027)
        $response = $this->actingAs($this->admin)->post(route('admin.students.store'), [
            'first_name'     => 'Juan',
            'last_name'      => 'Dela Cruz',
            'student_number' => '2025-0001',
            'grade_level'    => 'Grade 2',
            'payment_scheme' => 'installment',
            'school_year_id' => $this->activeSy->id,
        ]);

        $response->assertRedirect(route('admin.registration.index', ['search' => '2025-0001']));

        $juan->refresh();
        $juanUser->refresh();

        // 1. Same User account & password hash preserved! Juan can log in with his Grade 1 credentials!
        $this->assertEquals($juanUser->id, $juan->user_id);
        $this->assertTrue(Hash::check('JuanExistingPass123!', $juanUser->password));

        // 2. Automatically marked as 'enrolled' for Grade 2 because his account is already activated
        $this->assertEquals('Grade 2', $juan->grade_level);
        $this->assertEquals('enrolled', $juan->enrollment_status);

        $grade2Enrollment = Enrollment::where('student_id', $juan->id)
            ->where('school_year_id', $this->activeSy->id)
            ->firstOrFail();
        $this->assertEquals('Grade 2', $grade2Enrollment->grade_level);
        $this->assertEquals('enrolled', $grade2Enrollment->enrollment_status);

        // 3. Grade 2 fees automatically assessed
        $this->assertEquals(1, StudentFee::where('student_id', $juan->id)->where('school_year_id', $this->activeSy->id)->count());
    }

    public function test_csv_import_marks_learners_as_enrolled_while_keeping_portal_status_pending_invite(): void
    {
        $csvContent = implode("\n", [
            'student_number,first_name,last_name,grade_level,academic_year',
            '2025-0888,Hist,Learner,Grade 3,2025-2026',
            '2026-0888,New,Learner,Grade 3,2026-2027',
        ]);

        $file = UploadedFile::fake()->createWithContent('mixed_years.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('admin.students.index'));

        $histStudent = Student::where('student_number', '2025-0888')->firstOrFail();
        $this->assertEquals('enrolled', $histStudent->enrollment_status);

        $newStudent = Student::where('student_number', '2026-0888')->firstOrFail();
        $this->assertEquals('enrolled', $newStudent->enrollment_status);
        $this->assertFalse($newStudent->isActivated());
        $this->assertEquals('pending_invite', $newStudent->portal_status);
    }
}

