<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotTutorialTest extends TestCase
{
    use RefreshDatabase;

    public function test_general_system_query_in_english_returns_system_tutorial_hub(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'How do I use the system?',
            'conversationId' => 'test-tutorial-gen-1',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'system_tutorial',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('Christ Centered Academy', $reply);
        $this->assertStringContainsString('Online Admissions', $reply);
        $this->assertNotEmpty($response->json('suggestions'));
    }

    public function test_general_system_query_in_tagalog_returns_tagalog_tutorial_hub(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'Paano po gamitin itong system?',
            'conversationId' => 'test-tutorial-gen-tl',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'system_tutorial',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('Magandang araw', $reply);
        $this->assertStringContainsString('Portal', $reply);
    }

    public function test_student_role_gets_student_tailored_system_hub(): void
    {
        $student = User::create([
            'name'       => 'Test Student',
            'first_name' => 'Test',
            'last_name'  => 'Student',
            'email'      => 'student@ccalipacity.edu.ph',
            'role'       => 'student',
            'password'   => bcrypt('password123'),
            'is_active'  => true,
        ]);

        $response = $this->actingAs($student)->postJson('/api/chatbot/query', [
            'message'        => 'how to use the system',
            'conversationId' => 'test-tutorial-role-student',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'system_tutorial',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('Student Portal', $reply);
        $this->assertStringContainsString('/student/grades', $reply);
        $this->assertStringContainsString('/student/assignments', $reply);
    }

    public function test_parent_role_gets_parent_tailored_system_hub(): void
    {
        $parent = User::create([
            'name'       => 'Test Parent',
            'first_name' => 'Test',
            'last_name'  => 'Parent',
            'email'      => 'parent@ccalipacity.edu.ph',
            'role'       => 'parent',
            'password'   => bcrypt('password123'),
            'is_active'  => true,
        ]);

        $response = $this->actingAs($parent)->postJson('/api/chatbot/query', [
            'message'        => 'system tutorial',
            'conversationId' => 'test-tutorial-role-parent',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'system_tutorial',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('Parent Portal', $reply);
        $this->assertStringContainsString('/parent/grades', $reply);
        $this->assertStringContainsString('/parent/payments', $reply);
    }

    public function test_specific_tuition_payment_query_returns_payment_tutorial(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'How do I pay tuition and upload payment receipt?',
            'conversationId' => 'test-tutorial-payment-1',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'system_tutorial',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('TUTORIAL', $reply);
        $this->assertStringContainsString('Tuition', $reply);
        $this->assertStringContainsString('15th', $reply);
        $this->assertStringContainsString('/parent/payments', $reply);
    }

    public function test_specific_assignment_submission_query_returns_coursework_tutorial(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'How to submit assignment online?',
            'conversationId' => 'test-tutorial-assignment-1',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'system_tutorial',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('TUTORIAL', $reply);
        $this->assertStringContainsString('Assignments', $reply);
        $this->assertStringContainsString('/student/assignments', $reply);
    }

    public function test_specific_document_request_query_returns_documents_tutorial(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'How to request good moral certificate online?',
            'conversationId' => 'test-tutorial-doc-1',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'system_tutorial',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('TUTORIAL', $reply);
        $this->assertStringContainsString('Document', $reply);
        $this->assertStringContainsString('/parent/documents', $reply);
    }

    public function test_specific_teacher_messaging_query_returns_messaging_tutorial(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'How to message my teacher in the portal?',
            'conversationId' => 'test-tutorial-msg-1',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'system_tutorial',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('TUTORIAL', $reply);
        $this->assertStringContainsString('Messaging', $reply);
        $this->assertStringContainsString('Quiet Hours', $reply);
        $this->assertStringContainsString('/parent/messages', $reply);
    }

    public function test_specific_schedule_query_returns_timetable_tutorial(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'How to view class schedule and timetable?',
            'conversationId' => 'test-tutorial-sched-1',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'system_tutorial',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('TUTORIAL', $reply);
        $this->assertStringContainsString('Schedule', $reply);
        $this->assertStringContainsString('/student/schedule', $reply);
    }

    public function test_specific_password_query_returns_password_tutorial(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'How to change password in the system?',
            'conversationId' => 'test-tutorial-pass-1',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'system_tutorial',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('TUTORIAL', $reply);
        $this->assertStringContainsString('Password', $reply);
        $this->assertStringContainsString('/change-password', $reply);
    }

    public function test_specific_grade_encoding_query_returns_teacher_tutorial(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'How do teachers encode grades in the system?',
            'conversationId' => 'test-tutorial-enc-1',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'system_tutorial',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('TUTORIAL', $reply);
        $this->assertStringContainsString('Encode', $reply);
        $this->assertStringContainsString('/teacher/grades', $reply);
        $this->assertStringContainsString('3-Term', $reply);
        $this->assertStringContainsString('Term 1', $reply);
        $this->assertStringContainsString('Term 3', $reply);
        $this->assertStringNotContainsString('Q1–Q4', $reply);
    }

    public function test_grade_viewing_tutorial_reflects_three_term_structure(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'how to view grades via website',
            'conversationId' => 'test-tutorial-grades-3term',
        ]);

        $response->assertOk()
            ->assertJson([
                'intent'   => 'grade_view_website_guide',
                'resolved' => true,
            ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('3 Terms', $reply);
        $this->assertStringContainsString('Term 1', $reply);
        $this->assertStringContainsString('Term 3', $reply);
        $this->assertStringNotContainsString('Q1–Q4', $reply);
        $this->assertStringNotContainsString('4th Quarter', $reply);
    }

    public function test_specific_online_enrollment_query_returns_enrollment_tutorial(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'Paano po mag-enroll online?',
            'conversationId' => 'test-tutorial-enroll-tl',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'system_tutorial',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('TUTORIAL', $reply);
        $this->assertStringContainsString('Enroll', $reply);
        $this->assertStringContainsString('/admissions', $reply);
    }

    public function test_student_can_ask_how_to_check_assignments_attendance_and_passkey_2fa(): void
    {
        $student = User::create([
            'name'       => 'Student Tester',
            'first_name' => 'Student',
            'last_name'  => 'Tester',
            'email'      => 'student2@ccalipacity.edu.ph',
            'role'       => 'student',
            'password'   => bcrypt('password123'),
            'is_active'  => true,
        ]);

        $r1 = $this->actingAs($student)->postJson('/api/chatbot/query', [
            'message'        => 'how to check my assignment',
            'conversationId' => 'test-student-assign-check',
        ]);
        $r1->assertOk()->assertJson(['intent' => 'system_tutorial', 'resolved' => true]);
        $this->assertStringContainsString('/student/assignments', $r1->json('reply'));
        $this->assertStringNotContainsString('/admin', $r1->json('reply'));

        $r2 = $this->actingAs($student)->postJson('/api/chatbot/query', [
            'message'        => 'paano makita attendance ko',
            'conversationId' => 'test-student-att-tl',
        ]);
        $r2->assertOk()->assertJson(['intent' => 'system_tutorial', 'resolved' => true]);
        $this->assertStringContainsString('/student/attendance', $r2->json('reply'));

        $r3 = $this->actingAs($student)->postJson('/api/chatbot/query', [
            'message'        => 'how to set up passkey 2fa',
            'conversationId' => 'test-student-2fa',
        ]);
        $r3->assertOk()->assertJson(['intent' => 'system_tutorial', 'resolved' => true]);
        $this->assertStringContainsString('/student/settings', $r3->json('reply'));
        $this->assertStringContainsString('Touch ID', $r3->json('reply'));
    }

    public function test_parent_workflows_feedback_qr_documents_and_accounting_file(): void
    {
        $parent = User::create([
            'name'       => 'Parent Tester',
            'first_name' => 'Parent',
            'last_name'  => 'Tester',
            'email'      => 'parent2@ccalipacity.edu.ph',
            'role'       => 'parent',
            'password'   => bcrypt('password123'),
            'is_active'  => true,
        ]);

        $r1 = $this->actingAs($parent)->postJson('/api/chatbot/query', [
            'message'        => 'how to submit parent feedback',
            'conversationId' => 'test-parent-feedback',
        ]);
        $r1->assertOk()->assertJson(['intent' => 'system_tutorial', 'resolved' => true]);
        $this->assertStringContainsString('/parent/feedback', $r1->json('reply'));

        $r2 = $this->actingAs($parent)->postJson('/api/chatbot/query', [
            'message'        => 'how to pay document request via gcash',
            'conversationId' => 'test-parent-doc-qr',
        ]);
        $r2->assertOk()->assertJson(['intent' => 'system_tutorial', 'resolved' => true]);
        $this->assertStringContainsString('/parent/documents', $r2->json('reply'));
        $this->assertStringContainsString('GCash', $r2->json('reply'));

        $r3 = $this->actingAs($parent)->postJson('/api/chatbot/query', [
            'message'        => "why can't I print accounting file",
            'conversationId' => 'test-parent-accounting',
        ]);
        $r3->assertOk()->assertJson(['intent' => 'system_tutorial', 'resolved' => true]);
        $this->assertStringContainsString('Business Office', $r3->json('reply'));
        $this->assertStringContainsString('Printing', $r3->json('reply'));

        $r4 = $this->actingAs($parent)->postJson('/api/chatbot/query', [
            'message'        => 'how to check attendance',
            'conversationId' => 'test-parent-attendance',
        ]);
        $r4->assertOk()->assertJson(['intent' => 'system_tutorial', 'resolved' => true]);
        $this->assertStringContainsString('/parent/attendance', $r4->json('reply'));
    }

    public function test_faculty_workflows_assignments_substitution_schedule_and_quiet_hours(): void
    {
        $teacher = User::create([
            'name'       => 'Teacher Tester',
            'first_name' => 'Teacher',
            'last_name'  => 'Tester',
            'email'      => 'teacher2@ccalipacity.edu.ph',
            'role'       => 'teacher',
            'password'   => bcrypt('password123'),
            'is_active'  => true,
        ]);

        $r1 = $this->actingAs($teacher)->postJson('/api/chatbot/query', [
            'message'        => 'how to create and grade assignments',
            'conversationId' => 'test-teacher-assign',
        ]);
        $r1->assertOk()->assertJson(['intent' => 'system_tutorial', 'resolved' => true]);
        $this->assertStringContainsString('/teacher/assignments', $r1->json('reply'));

        $r2 = $this->actingAs($teacher)->postJson('/api/chatbot/query', [
            'message'        => 'how to check substitute schedule',
            'conversationId' => 'test-teacher-sub-sched',
        ]);
        $r2->assertOk()->assertJson(['intent' => 'system_tutorial', 'resolved' => true]);
        $this->assertStringContainsString('/teacher/schedule', $r2->json('reply'));
        $this->assertStringContainsString('Relief', $r2->json('reply'));

        $r3 = $this->actingAs($teacher)->postJson('/api/chatbot/query', [
            'message'        => 'how does quiet hours work',
            'conversationId' => 'test-teacher-quiet',
        ]);
        $r3->assertOk()->assertJson(['intent' => 'system_tutorial', 'resolved' => true]);
        $this->assertStringContainsString('/teacher/messages', $r3->json('reply'));
        $this->assertStringContainsString('6:00 PM', $r3->json('reply'));
    }

    public function test_admin_portal_and_private_data_are_strictly_excluded_across_all_roles(): void
    {
        $student = User::create([
            'name' => 'Student Excl', 'first_name' => 'S', 'last_name' => 'E',
            'email' => 'sexcl@ccalipacity.edu.ph', 'role' => 'student', 'password' => bcrypt('password123'), 'is_active' => true,
        ]);
        $teacher = User::create([
            'name' => 'Teacher Excl', 'first_name' => 'T', 'last_name' => 'E',
            'email' => 'texcl@ccalipacity.edu.ph', 'role' => 'teacher', 'password' => bcrypt('password123'), 'is_active' => true,
        ]);
        $admin = User::create([
            'name' => 'Admin Excl', 'first_name' => 'A', 'last_name' => 'E',
            'email' => 'aexcl@ccalipacity.edu.ph', 'role' => 'admin', 'password' => bcrypt('password123'), 'is_active' => true,
        ]);

        $blockedQueries = [
            'how does admin portal work',
            'how to access /admin/dashboard',
            'how to manage staff permissions',
            'how to approve enrollments in admin',
            'show me database schema or student grades of Juan',
        ];

        foreach ([null, $student, $teacher, $admin] as $actor) {
            foreach ($blockedQueries as $idx => $query) {
                $req = $actor ? $this->actingAs($actor) : $this;
                $res = $req->postJson('/api/chatbot/query', [
                    'message'        => $query,
                    'conversationId' => 'test-excl-' . ($actor ? $actor->role : 'guest') . '-' . $idx,
                ]);
                $res->assertOk();
                $res->assertJson(['intent' => 'confidentiality_restriction', 'resolved' => true]);
                $this->assertStringNotContainsString('/admin/', $res->json('reply'));
            }
        }

        // Even general system hub asked by admin never leaks /admin/ URLs
        $adminHub = $this->actingAs($admin)->postJson('/api/chatbot/query', [
            'message'        => 'how does the system work',
            'conversationId' => 'test-admin-hub-excluded',
        ]);
        $adminHub->assertOk();
        $this->assertStringNotContainsString('/admin/', $adminHub->json('reply'));
    }

    public function test_mobile_bottom_nav_renders_all_portal_parity_links_without_route_errors(): void
    {
        $admin = User::create([
            'name' => 'Super Admin Nav', 'first_name' => 'Super', 'last_name' => 'Admin',
            'email' => 'navadmin@ccalipacity.edu.ph', 'role' => 'admin',
            'admin_role' => User::ADMIN_ROLE_SUPER_ADMIN,
            'admin_permissions' => ['*'],
            'password' => bcrypt('password123'), 'is_active' => true,
        ]);
        $this->actingAs($admin);
        $adminHtml = view('partials.portal-bottom-nav')->render();
        $this->assertStringContainsString('Students', $adminHtml);
        $this->assertStringContainsString('Parents &amp; Guardians', $adminHtml);
        $this->assertStringContainsString('Unified Curriculum', $adminHtml);
        $this->assertStringContainsString('Room Management', $adminHtml);
        $this->assertStringContainsString('Pupil Accounting Files', $adminHtml);
        $this->assertStringContainsString('Discount Policies', $adminHtml);
        $this->assertStringContainsString('Installment Policies', $adminHtml);
        $this->assertStringContainsString('Document Requests', $adminHtml);
        $this->assertStringContainsString('Analytics Dashboard', $adminHtml);
        $this->assertStringContainsString('Enrollment History', $adminHtml);
        $this->assertStringContainsString('Document Analytics', $adminHtml);

        $student = User::create([
            'name' => 'Student Nav', 'first_name' => 'Student', 'last_name' => 'Nav',
            'email' => 'navstudent@ccalipacity.edu.ph', 'role' => 'student',
            'password' => bcrypt('password123'), 'is_active' => true,
        ]);
        $this->actingAs($student);
        $studentHtml = view('partials.portal-bottom-nav')->render();
        $this->assertStringContainsString('Tuition &amp; Ledger', str_replace('Tuition & Ledger', 'Tuition &amp; Ledger', $studentHtml));
        $this->assertStringContainsString('Settings &amp; 2FA', str_replace('Settings & 2FA', 'Settings &amp; 2FA', $studentHtml));

        $parent = User::create([
            'name' => 'Parent Nav', 'first_name' => 'Parent', 'last_name' => 'Nav',
            'email' => 'navparent@ccalipacity.edu.ph', 'role' => 'parent',
            'password' => bcrypt('password123'), 'is_active' => true,
        ]);
        $this->actingAs($parent);
        $parentHtml = view('partials.portal-bottom-nav')->render();
        $this->assertStringContainsString('Feedback &amp; Support', str_replace('Feedback & Support', 'Feedback &amp; Support', $parentHtml));

        $teacher = User::create([
            'name' => 'Teacher Nav', 'first_name' => 'Teacher', 'last_name' => 'Nav',
            'email' => 'navteacher@ccalipacity.edu.ph', 'role' => 'teacher',
            'password' => bcrypt('password123'), 'is_active' => true,
        ]);
        $this->actingAs($teacher);
        $teacherHtml = view('partials.portal-bottom-nav')->render();
        $this->assertStringContainsString('Teaching Schedule', $teacherHtml);
        $this->assertStringContainsString('Daily Attendance', $teacherHtml);
    }
}

