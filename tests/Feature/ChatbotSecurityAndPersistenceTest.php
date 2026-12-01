<?php

namespace Tests\Feature;

use App\Models\ChatbotLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotSecurityAndPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_chatbot_query_rejects_oversized_messages_and_returns_telemetry(): void
    {
        $oversized = $this->postJson('/api/chatbot/query', [
            'message' => str_repeat('a', 1005),
        ]);
        $oversized->assertStatus(422);

        $student = User::create([
            'name' => 'Student Tester',
            'first_name' => 'Student',
            'last_name' => 'Tester',
            'email' => 'student.telemetry@ccalipacity.edu.ph',
            'role' => 'student',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $ok = $this->actingAs($student)->postJson('/api/chatbot/query', [
            'message' => 'who are you',
            'conversationId' => 'conv_student_1',
        ]);

        $ok->assertStatus(200)
           ->assertJsonStructure(['reply', 'logId', 'responseTimeMs', 'suggestions']);

        $this->assertContains('How to Check Assignments', $ok->json('suggestions'));

        $this->assertDatabaseHas('chatbot_logs', [
            'id' => $ok->json('logId'),
            'user_id' => $student->id,
            'user_role' => 'student',
            'intent' => 'bot_identity',
        ]);
    }

    public function test_chatbot_feedback_endpoint_enforces_ownership(): void
    {
        $owner = User::create([
            'name' => 'Owner User',
            'first_name' => 'Owner',
            'last_name' => 'User',
            'email' => 'owner.fb@ccalipacity.edu.ph',
            'role' => 'parent',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $stranger = User::create([
            'name' => 'Stranger User',
            'first_name' => 'Stranger',
            'last_name' => 'User',
            'email' => 'stranger.fb@ccalipacity.edu.ph',
            'role' => 'parent',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $resp = $this->actingAs($owner)->postJson('/api/chatbot/query', [
            'message' => 'how to submit parent feedback',
        ]);
        $logId = $resp->json('logId');
        $this->assertNotNull($logId);

        // Stranger cannot vote on Owner's log
        $this->actingAs($stranger)->postJson('/api/chatbot/feedback', [
            'logId' => $logId,
            'feedback' => 'unhelpful',
        ])->assertStatus(403);

        // Owner can vote helpful
        $this->actingAs($owner)->postJson('/api/chatbot/feedback', [
            'logId' => $logId,
            'feedback' => 'helpful',
        ])->assertStatus(200)->assertJson(['success' => true, 'feedback' => 'helpful']);

        $this->assertDatabaseHas('chatbot_logs', [
            'id' => $logId,
            'feedback' => 'helpful',
        ]);
    }

    public function test_live_chat_transfer_requires_secret_token_anti_idor(): void
    {
        $create = $this->postJson('/api/chatbot/transfer/request', [
            'name' => 'Guest Parent',
            'email' => 'guestparent@example.com',
            'concern' => 'Need help with enrollment documents',
            'conversationId' => 'conv_guest_live_1',
        ]);

        $create->assertStatus(200)->assertJson(['success' => true]);
        $transferId = $create->json('transferId');
        $transferToken = $create->json('transferToken');

        $this->assertNotEmpty($transferId);
        $this->assertNotEmpty($transferToken);

        // Attacker without token gets 403
        $this->getJson("/api/chatbot/transfer/status?transferId={$transferId}")
            ->assertStatus(403);

        $this->postJson('/api/chatbot/transfer/cancel', [
            'transferId' => $transferId,
            'transferToken' => 'wrong-token-value',
        ])->assertStatus(403);

        $this->postJson('/api/chatbot/transfer/message', [
            'transferId' => $transferId,
            'message' => 'spoofed message',
        ])->assertStatus(403);

        // Authorized caller with secret token succeeds
        $this->withHeader('X-Transfer-Token', $transferToken)
            ->getJson("/api/chatbot/transfer/status?transferId={$transferId}")
            ->assertStatus(200)
            ->assertJson(['status' => 'pending', 'transferId' => $transferId]);
    }

    public function test_secretary_with_communication_permission_can_poll_admin_live_chat(): void
    {
        $secretary = User::create([
            'name' => 'Secretary Admin',
            'first_name' => 'School',
            'last_name' => 'Secretary',
            'email' => 'sec.livechat@ccalipacity.edu.ph',
            'role' => 'admin',
            'admin_role' => User::ADMIN_ROLE_SECRETARY,
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $this->actingAs($secretary)
            ->getJson('/admin/live-chat/pending')
            ->assertStatus(200)
            ->assertJsonStructure(['pending_count', 'active_count', 'transfers']);

        // Registrar without communication/system permission is denied
        $registrar = User::create([
            'name' => 'Registrar Admin',
            'first_name' => 'Registrar',
            'last_name' => 'Admin',
            'email' => 'reg.livechat@ccalipacity.edu.ph',
            'role' => 'admin',
            'admin_role' => User::ADMIN_ROLE_REGISTRAR,
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $this->actingAs($registrar)
            ->getJson('/admin/live-chat/pending')
            ->assertStatus(403);
    }

    public function test_teacher_grade_query_bypasses_student_clarification_and_personal_guide_supports_tagalog(): void
    {
        // Guest asking in Tagalog for personal Form 138 gets Tagalog instructions
        $guestPersonalTagalog = $this->postJson('/api/chatbot/query', [
            'message' => 'paano makita ang grades via personal sa paaralan',
        ]);
        $guestPersonalTagalog->assertStatus(200)
            ->assertJson(['intent' => 'grade_view_personal_guide']);
        $this->assertStringContainsString('Registrar', $guestPersonalTagalog->json('reply'));
        $this->assertStringContainsString('Lunes hanggang Biyernes', $guestPersonalTagalog->json('reply'));

        $teacher = User::create([
            'name' => 'Teacher One',
            'first_name' => 'Teacher',
            'last_name' => 'One',
            'email' => 'teacher.grades@ccalipacity.edu.ph',
            'role' => 'teacher',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $teacherResp = $this->actingAs($teacher)->postJson('/api/chatbot/query', [
            'message' => 'how to view grades',
        ]);
        $teacherResp->assertStatus(200);
        $this->assertNotEquals('grade_view_clarification', $teacherResp->json('intent'));
    }

    public function test_admin_chatbot_logs_page_does_not_nest_bulk_delete_form(): void
    {
        $admin = User::create([
            'name' => 'Super Admin Logs',
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'email' => 'logsadmin@ccalipacity.edu.ph',
            'role' => 'admin',
            'admin_role' => User::ADMIN_ROLE_SUPER_ADMIN,
            'admin_permissions' => ['*'],
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        ChatbotLog::create([
            'user_role' => 'guest',
            'user_message' => 'test log query',
            'intent' => 'greeting',
            'bot_response' => str_repeat('Hello from Marjuru. ', 10),
            'is_resolved' => true,
            'feedback' => 'helpful',
            'response_time_ms' => 12,
        ]);

        $resp = $this->actingAs($admin)->get('/admin/chatbot-logs');
        $resp->assertStatus(200);
        $html = $resp->getContent();

        $this->assertStringContainsString('id="bulkDeleteForm"', $html);
        $this->assertStringContainsString('View Full Response', $html);
        // Verify bulkDeleteForm is NOT inside any GET filter form
        $this->assertDoesNotMatchRegularExpression('/<form[^>]+method="GET"[^>]*>(?:(?!<\/form>).)*?id="bulkDeleteForm"/si', $html);
    }
}
