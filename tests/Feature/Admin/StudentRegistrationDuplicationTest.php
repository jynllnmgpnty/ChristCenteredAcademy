<?php

namespace Tests\Feature\Admin;

use Tests\TestCase;
use App\Models\User;
use App\Models\Student;
use App\Models\SchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

class StudentRegistrationDuplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'System Admin',
            'first_name' => 'System',
            'last_name' => 'Admin',
            'email' => 'admin@ccalipacity.edu.ph',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function createSchoolYear(): SchoolYear
    {
        return SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date' => '2027-05-31',
            'is_active' => true,
        ]);
    }

    public function test_cannot_register_student_with_duplicate_student_number(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        // Register first student
        $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'student_number' => 'STU-2026-0001',
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
        ]);

        $this->assertDatabaseHas('students', ['student_number' => 'STU-2026-0001']);

        // Attempt to register second student with identical student_number
        $response = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Pedro',
            'last_name' => 'Santos',
            'student_number' => 'STU-2026-0001',
            'grade_level' => 'Grade 2',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'full_payment',
            'school_year_id' => $sy->id,
        ]);

        $response->assertSessionHasErrors(['student_number']);
        $this->assertEquals(1, Student::where('student_number', 'STU-2026-0001')->count());
    }

    public function test_cannot_register_student_when_user_with_same_id_number_exists(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        // Create a pre-existing User with student_id_number
        User::create([
            'name' => 'Existing User',
            'first_name' => 'Existing',
            'last_name' => 'User',
            'email' => 'existing.user@ccalipacity.edu.ph',
            'password' => bcrypt('password'),
            'role' => 'student',
            'student_id_number' => '2026-9999',
            'is_active' => true,
        ]);

        // Attempt to register student with colliding student_number
        $response = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Carlos',
            'last_name' => 'Yulo',
            'student_number' => '2026-9999',
            'grade_level' => 'Grade 5',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
        ]);

        $response->assertSessionHasErrors(['student_number']);
        $this->assertDatabaseMissing('students', ['student_number' => '2026-9999']);
    }

    public function test_cannot_register_student_when_student_id_number_already_exists(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        // Pre-create user with same student_id_number 2026-0002
        User::create([
            'name' => 'Pre-existing User Owner',
            'first_name' => 'Pre-existing',
            'last_name' => 'Owner',
            'email' => null,
            'password' => bcrypt('password'),
            'role' => 'student',
            'student_id_number' => '2026-0002',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'student_number' => '2026-0002',
            'grade_level' => 'Grade 3',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
        ]);

        $response->assertSessionHasErrors(['student_number']);
        $this->assertDatabaseMissing('students', ['student_number' => '2026-0002']);
    }

    public function test_cannot_register_student_with_duplicate_demographics(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        // First registration
        $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'student_number' => '2026-0010',
            'date_of_birth' => '2015-06-15',
            'grade_level' => 'Grade 4',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
        ]);

        $this->assertDatabaseHas('students', ['student_number' => '2026-0010']);

        // Attempt duplicate registration of same child with a different student number
        $response = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'student_number' => '2026-0011', // different student number
            'date_of_birth' => '2015-06-15', // same birthdate
            'grade_level' => 'Grade 4',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
        ]);

        $response->assertSessionHasErrors(['first_name']);
        $this->assertDatabaseMissing('students', ['student_number' => '2026-0011']);
    }

    public function test_cannot_double_submit_with_same_token(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        $token = 'unique_sub_token_12345';

        // 1st submission
        $res1 = $this->actingAs($admin)->post(route('admin.students.store'), [
            '_submission_token' => $token,
            'first_name' => 'Gabriel',
            'last_name' => 'Mendoza',
            'student_number' => '2026-0050',
            'grade_level' => 'Kindergarten',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'full_payment',
            'school_year_id' => $sy->id,
        ]);

        $res1->assertRedirect(route('admin.registration.index', ['search' => '2026-0050']));
        $this->assertDatabaseHas('students', ['student_number' => '2026-0050']);

        // 2nd rapid submission with identical token
        $res2 = $this->actingAs($admin)->post(route('admin.students.store'), [
            '_submission_token' => $token,
            'first_name' => 'Gabriel',
            'last_name' => 'Mendoza',
            'student_number' => '2026-0050',
            'grade_level' => 'Kindergarten',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'full_payment',
            'school_year_id' => $sy->id,
        ]);

        // Second submission should be intercepted by idempotency guard
        $res2->assertRedirect(route('admin.registration.index'));
        $res2->assertSessionHas('info');
        $this->assertEquals(1, Student::where('student_number', '2026-0050')->count());
    }

    public function test_admin_can_generate_next_student_number(): void
    {
        $admin = $this->createAdmin();
        $this->createSchoolYear();

        // Create an existing student
        Student::create([
            'student_number' => '2026-0005',
            'first_name' => 'Existing',
            'last_name' => 'Student',
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
        ]);

        $response = $this->actingAs($admin)->getJson(route('admin.students.next-number', ['year' => '2026']));
        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'next_student_number' => '2026-0006',
        ]);
    }

    public function test_admin_can_check_duplicate_live(): void
    {
        $admin = $this->createAdmin();
        
        Student::create([
            'student_number' => '2026-0100',
            'lrn' => '123456789099',
            'first_name' => 'Jessica',
            'last_name' => 'Alba',
            'date_of_birth' => '2016-01-20',
            'grade_level' => 'Grade 2',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
        ]);

        // Conflict check for student_number
        $response = $this->actingAs($admin)->postJson(route('admin.students.check-duplicate'), [
            'student_number' => '2026-0100',
        ]);
        $response->assertOk();
        $response->assertJson([
            'has_duplicate' => true,
        ]);
        $this->assertArrayHasKey('student_number', $response->json('conflicts'));

        // Available check for student_number
        $responseAvail = $this->actingAs($admin)->postJson(route('admin.students.check-duplicate'), [
            'student_number' => '2026-9999',
        ]);
        $responseAvail->assertOk();
        $responseAvail->assertJson([
            'has_duplicate' => false,
            'conflicts' => [],
        ]);

        // Demographic duplicate check
        $responseDemo = $this->actingAs($admin)->postJson(route('admin.students.check-duplicate'), [
            'first_name' => 'Jessica',
            'last_name' => 'Alba',
            'date_of_birth' => '2016-01-20',
        ]);
        $responseDemo->assertOk();
        $responseDemo->assertJson([
            'has_duplicate' => true,
        ]);
        $this->assertArrayHasKey('demographic', $responseDemo->json('conflicts'));
    }

    public function test_can_register_student_with_same_demographics_when_override_is_confirmed(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        // 1st student
        Student::create([
            'student_number' => '2026-0201',
            'first_name' => 'Angela',
            'last_name' => 'Santos',
            'date_of_birth' => '2017-05-10',
            'grade_level' => 'Grade 3',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
        ]);

        // 2nd student (e.g. twin) with allow_duplicate_demographics flag checked
        $response = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Angela',
            'last_name' => 'Santos',
            'student_number' => '2026-0202',
            'date_of_birth' => '2017-05-10',
            'grade_level' => 'Grade 3',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
            'allow_duplicate_demographics' => '1',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('students', ['student_number' => '2026-0202']);
    }

    public function test_can_register_student_with_different_middle_name_without_duplicate_block(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        // 1st student with middle name 'Cruz'
        Student::create([
            'student_number' => '2026-0301',
            'first_name' => 'John',
            'middle_name' => 'Cruz',
            'last_name' => 'Reyes',
            'date_of_birth' => '2018-09-12',
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
        ]);

        // 2nd student with same first/last/DOB but different middle name 'Aquino'
        $response = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'John',
            'middle_name' => 'Aquino',
            'last_name' => 'Reyes',
            'student_number' => '2026-0302',
            'date_of_birth' => '2018-09-12',
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('students', ['student_number' => '2026-0302']);
    }

    public function test_multiple_students_with_na_lrn_do_not_collide(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        // First student with N/A LRN
        $res1 = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Student',
            'last_name' => 'One',
            'student_number' => '2026-0401',
            'lrn' => 'N/A',
            'grade_level' => 'Kindergarten',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
        ]);
        $res1->assertSessionHasNoErrors();

        // Second student also with N/A LRN
        $res2 = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Student',
            'last_name' => 'Two',
            'student_number' => '2026-0402',
            'lrn' => 'N/A',
            'grade_level' => 'Kindergarten',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
        ]);
        $res2->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', ['student_number' => '2026-0401', 'lrn' => null]);
        $this->assertDatabaseHas('students', ['student_number' => '2026-0402', 'lrn' => null]);
    }

    public function test_registration_without_enrollment_status_defaults_to_enrolled_with_portal_pending_invite(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        $response = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Pending',
            'last_name' => 'Learner',
            'student_number' => '2026-0501',
            'grade_level' => 'Grade 1',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
            // enrollment_status omitted from registration form
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('students', [
            'student_number' => '2026-0501',
            'enrollment_status' => 'enrolled',
        ]);
        $student = Student::where('student_number', '2026-0501')->firstOrFail();
        $this->assertEquals('pending_invite', $student->portal_status);
    }
}
