<?php

namespace Tests\Feature\Auth;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use App\Services\Backup\RecoveryService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class SecurityAuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $studentUser;
    protected Student $student;
    protected User $otherStudentUser;
    protected Student $otherStudent;
    protected User $teacher;
    protected SchoolYear $schoolYear;
    protected Subject $subject;
    protected SubjectAssignment $subjectAssignment;
    protected Assignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolYear = SchoolYear::create([
            'name' => '2026 - 2027',
            'is_current' => true,
            'start_date' => '2026-06-01',
            'end_date' => '2027-03-31',
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'admin_permissions' => ['*'],
            'is_active' => true,
            'password' => Hash::make('AdminPass123!'),
        ]);

        $this->studentUser = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
        ]);
        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'school_year_id' => $this->schoolYear->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'grade_level' => 'Grade 1',
            'gender' => 'Male',
            'student_number' => 'STU-001',
            'enrollment_status' => 'enrolled',
        ]);

        $this->otherStudentUser = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
        ]);
        $this->otherStudent = Student::create([
            'user_id' => $this->otherStudentUser->id,
            'school_year_id' => $this->schoolYear->id,
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'grade_level' => 'Grade 1',
            'gender' => 'Female',
            'student_number' => 'STU-002',
            'enrollment_status' => 'enrolled',
        ]);

        $this->teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $this->subject = Subject::create([
            'name' => 'English 1',
            'code' => 'ENG-1',
            'grade_level' => 'Grade 1',
        ]);

        $this->subjectAssignment = SubjectAssignment::create([
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id,
            'school_year_id' => $this->schoolYear->id,
            'grade_level' => 'Grade 1',
        ]);

        $this->assignment = Assignment::create([
            'subject_assignment_id' => $this->subjectAssignment->id,
            'title' => 'Reading Essay',
            'type' => 'assignment',
            'quarter' => 1,
            'due_date' => now()->addDays(7),
            'created_by' => $this->teacher->id,
        ]);
    }

    /**
     * Test 1: Unauthenticated guests cannot access /clear-rate-limit.
     */
    public function test_clear_rate_limit_blocks_unauthenticated_guests(): void
    {
        $response = $this->get(route('clear.rate.limit'));
        $response->assertStatus(403);
    }

    /**
     * Test 2: Non-admin users (students) cannot access /clear-rate-limit.
     */
    public function test_clear_rate_limit_blocks_non_admin_users(): void
    {
        $response = $this->actingAs($this->studentUser)->get(route('clear.rate.limit'));
        $response->assertStatus(403);
    }

    /**
     * Test 3: Authenticated administrators can access /clear-rate-limit.
     */
    public function test_clear_rate_limit_allows_authenticated_admins(): void
    {
        $response = $this->actingAs($this->admin)->get(route('clear.rate.limit'));
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');
    }

    /**
     * Test 4: Verify /api/mcp has rate limiting attached in route collection.
     */
    public function test_api_mcp_endpoint_has_throttle_middleware(): void
    {
        $routes = Route::getRoutes()->getByName('mcp.endpoint');
        $this->assertNotNull($routes);
        $middleware = $routes->gatherMiddleware();
        $this->assertContains('throttle:60,1', $middleware);
    }

    /**
     * Test 5: Backup upload rejects malicious binary masquerading as SQL dump.
     */
    public function test_backup_upload_rejects_executable_disguised_as_sql(): void
    {
        Storage::fake('local');

        // Create fake file with Windows executable signature 'MZ...'
        $fakeExecutable = UploadedFile::fake()->createWithContent(
            'malicious.sql',
            "MZ\x90\x00\x03\x00\x00\x00\x04\x00\x00\x00\xff\xff\x00\x00"
        );

        $response = $this->actingAs($this->admin)->post(route('admin.settings.backups.upload'), [
            'backup_file' => $fakeExecutable,
        ]);

        $response->assertSessionHas('error', 'Security validation failed: File content does not match the expected archive or SQL dump format.');
    }

    /**
     * Test 6: RecoveryService rejects Zip Slip path traversal entries.
     */
    public function test_recovery_service_rejects_zip_slip_traversal(): void
    {
        $tempZipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_zipslip_' . uniqid() . '.zip';
        $zip = new ZipArchive();
        $zip->open($tempZipPath, ZipArchive::CREATE);
        $zip->addFromString('../evil.txt', 'malicious payload');
        $zip->close();

        $recoveryService = app(RecoveryService::class);

        $reflection = new \ReflectionClass($recoveryService);
        $method = $reflection->getMethod('restoreFullArchive');
        $method->setAccessible(true);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Zip archive integrity check failed: Detected suspicious path traversal entry');

        try {
            $method->invoke($recoveryService, $tempZipPath);
        } finally {
            if (file_exists($tempZipPath)) {
                @unlink($tempZipPath);
            }
        }
    }

    /**
     * Test 7: Submission download requires authentication.
     */
    public function test_assignment_submission_download_requires_authentication(): void
    {
        Storage::fake('local');
        $fakePath = 'assignments/submissions/sample.pdf';
        Storage::disk('local')->put($fakePath, 'dummy content');

        $submission = AssignmentSubmission::create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'submission_file' => $fakePath,
            'file_name' => 'sample.pdf',
            'file_type' => 'pdf',
            'file_size' => 1234,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $response = $this->get(route('assignments.submission.download', $submission->id));
        $response->assertRedirect(route('login'));
    }

    /**
     * Test 8: Unauthorized student cannot download another student's submission (Anti-IDOR).
     */
    public function test_unauthorized_student_cannot_download_other_student_submission(): void
    {
        Storage::fake('local');
        $fakePath = 'assignments/submissions/sample.pdf';
        Storage::disk('local')->put($fakePath, 'dummy content');

        $submission = AssignmentSubmission::create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'submission_file' => $fakePath,
            'file_name' => 'sample.pdf',
            'file_type' => 'pdf',
            'file_size' => 1234,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        // Acting as other student
        $response = $this->actingAs($this->otherStudentUser)->get(route('assignments.submission.download', $submission->id));
        $response->assertStatus(403);
    }

    /**
     * Test 9: Owning student can download their own submission.
     */
    public function test_owning_student_can_download_their_submission(): void
    {
        Storage::fake('local');
        $fakePath = 'assignments/submissions/sample.pdf';
        Storage::disk('local')->put($fakePath, 'dummy content');

        $submission = AssignmentSubmission::create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'submission_file' => $fakePath,
            'file_name' => 'sample.pdf',
            'file_type' => 'pdf',
            'file_size' => 1234,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($this->studentUser)->get(route('assignments.submission.download', $submission->id));
        $response->assertStatus(200);
    }

    /**
     * Test 10: Assigned teacher can download the student's submission.
     */
    public function test_assigned_teacher_can_download_student_submission(): void
    {
        Storage::fake('local');
        $fakePath = 'assignments/submissions/sample.pdf';
        Storage::disk('local')->put($fakePath, 'dummy content');

        $submission = AssignmentSubmission::create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'submission_file' => $fakePath,
            'file_name' => 'sample.pdf',
            'file_type' => 'pdf',
            'file_size' => 1234,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($this->teacher)->get(route('assignments.submission.download', $submission->id));
        $response->assertStatus(200);
    }

    /**
     * Test 11: Admin can download any student submission.
     */
    public function test_admin_can_download_student_submission(): void
    {
        Storage::fake('local');
        $fakePath = 'assignments/submissions/sample.pdf';
        Storage::disk('local')->put($fakePath, 'dummy content');

        $submission = AssignmentSubmission::create([
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'submission_file' => $fakePath,
            'file_name' => 'sample.pdf',
            'file_type' => 'pdf',
            'file_size' => 1234,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('assignments.submission.download', $submission->id));
        $response->assertStatus(200);
    }
}
