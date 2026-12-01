<?php

namespace Tests\Feature;

use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\SystemNotification;
use App\Models\User;
use App\Notifications\NewAssignmentPush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AssignmentParentNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private User $studentUser;
    private User $parentUser;
    private Student $student;
    private ParentRecord $parentRecord;
    private SchoolYear $schoolYear;
    private Subject $subject;
    private SubjectAssignment $load;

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
            'name' => 'Faculty Teacher',
            'first_name' => 'Faculty',
            'last_name' => 'Teacher',
            'email' => 'faculty@test.com',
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

        $this->parentUser = User::create([
            'name' => 'Dindo Garcia',
            'first_name' => 'Dindo',
            'last_name' => 'Garcia',
            'email' => 'parent.garcia@test.com',
            'role' => 'parent',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->parentRecord = ParentRecord::create([
            'user_id' => $this->parentUser->id,
            'first_name' => 'Dindo',
            'last_name' => 'Garcia',
            'email' => 'parent.garcia@test.com',
            'phone' => '09123456789',
        ]);

        $this->parentRecord->students()->attach($this->student->id, ['relationship' => 'Father']);

        $this->subject = Subject::create([
            'name' => 'Science & Biology',
            'code' => 'SCI10',
            'grade_level' => 'Grade 10',
        ]);

        $this->load = SubjectAssignment::create([
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id,
            'grade_level' => 'Grade 10',
            'school_year_id' => $this->schoolYear->id,
        ]);
    }

    public function test_posting_assignment_notifies_both_student_and_linked_parent(): void
    {
        Notification::fake();

        $response = $this->actingAs($this->teacher)
            ->post(route('teacher.assignments.store'), [
                'subject_assignment_id' => $this->load->id,
                'title' => 'Cell Structure Model',
                'type' => 'assignment',
                'quarter' => 1,
                'due_date' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'max_points' => 100,
                'instructions' => 'Create a 3D model of an animal or plant cell.',
            ]);

        $response->assertRedirect(route('teacher.assignments.index', ['class_id' => $this->load->id, 'quarter' => 1]));
        $response->assertSessionHas('success');

        // Verify Student received in-app system notification
        $studentNotif = SystemNotification::where('notifiable_id', $this->studentUser->id)->first();
        $this->assertNotNull($studentNotif, 'Student did not receive in-app notification.');
        $this->assertStringContainsString('Cell Structure Model', $studentNotif->data['title'] ?? '');

        // Verify Parent received in-app system notification
        $parentNotif = SystemNotification::where('notifiable_id', $this->parentUser->id)->first();
        $this->assertNotNull($parentNotif, 'Parent did not receive in-app notification.');
        $this->assertStringContainsString('Cell Structure Model', $parentNotif->data['title'] ?? '');
        $this->assertStringContainsString('parent/dashboard', $parentNotif->data['action_url'] ?? '');

        // Verify Web Push was dispatched to student and parent
        Notification::assertSentTo(
            [$this->studentUser, $this->parentUser],
            NewAssignmentPush::class
        );
    }

    public function test_parent_dashboard_displays_recent_classwork(): void
    {
        // First create an assignment
        $this->actingAs($this->teacher)
            ->post(route('teacher.assignments.store'), [
                'subject_assignment_id' => $this->load->id,
                'title' => 'Cell Structure Model',
                'type' => 'assignment',
                'quarter' => 1,
                'due_date' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'max_points' => 100,
            ]);

        $response = $this->actingAs($this->parentUser)
            ->get(route('parent.dashboard', ['child_id' => $this->student->id]));

        $response->assertStatus(200);
        $response->assertSee('Recent Classwork & Tasks');
        $response->assertSee('Cell Structure Model');
        $response->assertSee('Science & Biology');
    }
}
