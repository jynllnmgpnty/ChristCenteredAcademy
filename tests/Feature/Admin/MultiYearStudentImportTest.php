<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MultiYearStudentImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $sy2024;
    private SchoolYear $sy2025;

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

        $this->sy2024 = SchoolYear::create([
            'name'       => '2024-2025',
            'start_date' => '2024-08-01',
            'end_date'   => '2025-05-31',
            'is_current' => false,
        ]);

        $this->sy2025 = SchoolYear::create([
            'name'       => '2025-2026',
            'start_date' => '2025-08-01',
            'end_date'   => '2026-05-31',
            'is_current' => true,
        ]);
    }

    /**
     * Test importing records for the same student across different academic years.
     * Both should succeed and reuse the same student user account.
     */
    public function test_import_allows_same_student_number_across_different_academic_years(): void
    {
        // Student user account exists
        $studentUser = User::create([
            'name'              => 'Dylan Baldivino',
            'first_name'        => 'Dylan',
            'last_name'         => 'Baldivino',
            'email'             => '24001@ccalipacity.edu.ph',
            'role'              => 'student',
            'student_id_number' => '24-001',
            'password'          => bcrypt('secret123'),
            'is_active'         => true,
        ]);

        $csvContent = implode("\n", [
            'student_number,first_name,last_name,grade_level,academic_year,lrn',
            '24-001,Dylan,Baldivino,Grade 1,2024-2025,109876543210',
            '24-001,Dylan,Baldivino,Grade 2,2025-2026,109876543210',
        ]);

        $file = UploadedFile::fake()->createWithContent('multi_year_students.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('admin.students.index'));
        $response->assertSessionHas('success');

        // Verify exactly one permanent student profile is maintained
        $records = Student::where('student_number', '24-001')->get();
        $this->assertCount(1, $records);
        $student = $records->first();
        $this->assertEquals($studentUser->id, $student->user_id);

        // Verify two historical enrollment records exist across the academic years
        $enrollments = $student->enrollments()->orderBy('school_year_id')->get();
        $this->assertCount(2, $enrollments);

        $this->assertEquals($this->sy2024->id, $enrollments[0]->school_year_id);
        $this->assertEquals('Grade 1', $enrollments[0]->grade_level);

        $this->assertEquals($this->sy2025->id, $enrollments[1]->school_year_id);
        $this->assertEquals('Grade 2', $enrollments[1]->grade_level);
    }

    /**
     * Test duplicate detection flags repeated student numbers within the SAME academic year in CSV.
     */
    public function test_import_detects_duplicate_student_number_within_same_academic_year(): void
    {
        $csvContent = implode("\n", [
            'student_number,first_name,last_name,grade_level,academic_year',
            '24-002,Alex,Mercer,Grade 3,2025-2026',
            '24-002,Alex,Mercer,Grade 3,2025-2026',
        ]);

        $file = UploadedFile::fake()->createWithContent('duplicate_students.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('admin.students.import'));
        $response->assertSessionHas('import_failures');

        $this->assertDatabaseCount('students', 1);
    }

    /**
     * Test re-importing an existing profile for the target academic year
     * updates the permanent profile and its enrollment instead of failing.
     */
    public function test_import_updates_existing_profile_for_target_school_year(): void
    {
        // Existing permanent profile without an enrollment row (legacy shape).
        Student::create([
            'student_number'    => '24-003',
            'first_name'        => 'John',
            'last_name'         => 'Doe',
            'grade_level'       => 'Grade 3',
            'school_year_id'    => $this->sy2025->id,
            'payment_scheme'    => 'installment',
            'enrollment_status' => 'pending',
        ]);

        // Corrected re-import of the same student in 2025-2026.
        $csvContent = implode("\n", [
            'student_number,first_name,last_name,grade_level,academic_year,enrollment_status',
            '24-003,John,Doe,Grade 4,2025-2026,enrolled',
        ]);

        $file = UploadedFile::fake()->createWithContent('existing_update.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.students.import.process'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('admin.students.index'));
        $response->assertSessionHas('success');

        $this->assertEquals(1, Student::where('student_number', '24-003')->count());
        $student = Student::where('student_number', '24-003')->first();
        $this->assertEquals('Grade 4', $student->grade_level);
        $this->assertEquals('enrolled', $student->enrollment_status);
        $this->assertEquals(1, Enrollment::where('student_id', $student->id)
            ->where('school_year_id', $this->sy2025->id)
            ->count());
        $this->assertEquals('Grade 4', $student->enrollments()
            ->where('school_year_id', $this->sy2025->id)
            ->value('grade_level'));
    }

    /**
     * Test AJAX duplicate check allows re-registering an existing student in a new school year.
     */
    public function test_check_duplicate_permits_student_number_in_different_school_year(): void
    {
        Student::create([
            'student_number'    => '24-005',
            'first_name'        => 'Clara',
            'last_name'         => 'Santos',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->sy2024->id,
            'payment_scheme'    => 'installment',
            'enrollment_status' => 'enrolled',
        ]);

        // Check for 2025-2026: Should NOT flag duplicate
        $response = $this->actingAs($this->admin)->postJson(route('admin.students.check-duplicate'), [
            'student_number' => '24-005',
            'school_year_id' => $this->sy2025->id,
        ]);

        $response->assertOk();
        $response->assertJson([
            'has_duplicate' => false,
        ]);

        // Check for 2024-2025: SHOULD flag duplicate
        $responseSy1 = $this->actingAs($this->admin)->postJson(route('admin.students.check-duplicate'), [
            'student_number' => '24-005',
            'school_year_id' => $this->sy2024->id,
        ]);

        $responseSy1->assertOk();
        $responseSy1->assertJson([
            'has_duplicate' => true,
        ]);
    }

    /**
     * Test manual re-registration keeps one permanent profile and adds a
     * second enrollment for the new academic year.
     */
    public function test_manual_student_registration_allows_same_student_number_in_different_school_year(): void
    {
        // 1. Register student in 2024-2025
        $this->actingAs($this->admin)->post(route('admin.students.store'), [
            'first_name'     => 'Beatrix',
            'last_name'      => 'Kiddo',
            'student_number' => '24-009',
            'grade_level'    => 'Grade 1',
            'payment_scheme' => 'installment',
            'school_year_id' => $this->sy2024->id,
        ]);

        $student = Student::where('student_number', '24-009')->first();
        $this->assertNotNull($student);
        $this->assertNotNull($student->user_id);
        $this->assertEquals($this->sy2024->id, $student->school_year_id);
        $this->assertEquals(1, $student->enrollments()->count());

        $userId = $student->user_id;

        // 2. Register same person in 2025-2026: should reuse the profile and user.
        $this->actingAs($this->admin)->post(route('admin.students.store'), [
            'first_name'     => 'Beatrix',
            'last_name'      => 'Kiddo',
            'student_number' => '24-009',
            'grade_level'    => 'Grade 2',
            'payment_scheme' => 'installment',
            'school_year_id' => $this->sy2025->id,
        ]);

        $this->assertEquals(1, Student::where('student_number', '24-009')->count());
        $student = Student::where('student_number', '24-009')->first();
        $this->assertCount(2, $student->enrollments);
        $this->assertEquals($userId, $student->user_id);
        $this->assertEquals($this->sy2025->id, $student->school_year_id);
        $this->assertEquals('Grade 2', $student->enrollments()->where('school_year_id', $this->sy2025->id)->value('grade_level'));

        // 3. Register the same person/year again: should fail without adding a row.
        $response = $this->actingAs($this->admin)->post(route('admin.students.store'), [
            'first_name'     => 'Beatrix',
            'last_name'      => 'Kiddo',
            'student_number' => '24-009',
            'grade_level'    => 'Grade 2',
            'payment_scheme' => 'installment',
            'school_year_id' => $this->sy2025->id,
        ]);

        $response->assertSessionHasErrors(['student_number']);
        $this->assertEquals(1, Student::where('student_number', '24-009')->count());
        $this->assertEquals(2, Enrollment::where('student_id', $student->id)->count());
    }

    /**
     * Test admin student index defaults to active school year.
     */
    public function test_admin_student_directory_defaults_to_active_school_year(): void
    {
        Student::create([
            'student_number'    => '24-010',
            'first_name'        => 'Historical',
            'last_name'         => 'Student',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->sy2024->id,
            'payment_scheme'    => 'installment',
            'enrollment_status' => 'enrolled',
        ]);

        Student::create([
            'student_number'    => '25-010',
            'first_name'        => 'Active',
            'last_name'         => 'Student',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->sy2025->id,
            'payment_scheme'    => 'installment',
            'enrollment_status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.students.index'));
        $response->assertOk();
        $response->assertSee('Student, Active');
        $response->assertDontSee('Student, Historical');

        // When explicitly filtering by SY 2024-2025:
        $responseHist = $this->actingAs($this->admin)->get(route('admin.students.index', [
            'school_year_id' => $this->sy2024->id,
        ]));
        $responseHist->assertOk();
        $responseHist->assertSee('Student, Historical');
        $responseHist->assertDontSee('Student, Active');
    }
}
