<?php

namespace Tests\Feature;

use App\Models\FeeStructure;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use App\Notifications\DirectMessagePush;
use App\Notifications\FeeDueReminderPush;
use App\Notifications\GeneralAnnouncementPush;
use App\Notifications\NewBillingStatementPush;
use App\Notifications\PaymentReceivedPush;
use App\Services\Finance\FeeAssessmentManager;
use App\Services\Finance\PaymentPostingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WebPushSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_cannot_store_push_subscriptions(): void
    {
        $response = $this->postJson('/push-subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-endpoint-guest',
            'keys' => [
                'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM',
                'auth' => 'tBHItJI5svbpez7KI4CCXg',
            ],
        ]);

        $response->assertStatus(401);
    }

    public function test_parent_student_and_teacher_can_store_and_delete_multiple_push_subscriptions(): void
    {
        $parentUser = User::factory()->create(['role' => 'parent']);
        $studentUser = User::factory()->create(['role' => 'student']);

        // Device 1 for Parent
        $res1 = $this->actingAs($parentUser)->postJson('/push-subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/parent-device-1',
            'keys' => [
                'p256dh' => 'key-p256dh-1',
                'auth' => 'key-auth-1',
            ],
            'contentEncoding' => 'aes128gcm',
        ]);
        $res1->assertOk()->assertJsonPath('success', true);

        // Device 2 for Parent
        $res2 = $this->actingAs($parentUser)->postJson('/push-subscriptions', [
            'endpoint' => 'https://web.push.apple.com/Q1parent-device-2',
            'keys' => [
                'p256dh' => 'key-p256dh-2',
                'auth' => 'key-auth-2',
            ],
        ]);
        $res2->assertOk()->assertJsonPath('success', true);

        $this->assertEquals(2, $parentUser->pushSubscriptions()->count());

        // Anti-IDOR: Student cannot delete Parent's subscription
        $this->actingAs($studentUser)->deleteJson('/push-subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/parent-device-1',
        ])->assertOk();
        $this->assertEquals(2, $parentUser->fresh()->pushSubscriptions()->count());

        // Parent deletes Device 1
        $this->actingAs($parentUser)->deleteJson('/push-subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/parent-device-1',
        ])->assertOk();

        $this->assertEquals(1, $parentUser->fresh()->pushSubscriptions()->count());
    }

    public function test_faculty_and_parent_chat_dispatches_direct_message_web_push(): void
    {
        \Carbon\Carbon::setTestNow('2026-11-11 10:00:00');
        Notification::fake();

        $teacherUser = User::factory()->create([
            'name' => 'Ms.Elena Santos',
            'role' => 'teacher',
        ]);

        $parentUser = User::factory()->create([
            'name' => 'Mr.Roberto Cruz',
            'role' => 'parent',
        ]);

        $parentRecord = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Roberto',
            'last_name' => 'Cruz',
            'email' => $parentUser->email,
        ]);

        // Subscribe both Teacher and Parent to Web Push
        $teacherUser->updatePushSubscription('https://fcm.googleapis.com/fcm/send/teacher-phone', 'pub1', 'auth1');
        $parentUser->updatePushSubscription('https://fcm.googleapis.com/fcm/send/parent-phone', 'pub2', 'auth2');

        // 1. Teacher sends message to Parent
        $this->actingAs($teacherUser)->postJson(route('teacher.messages.store'), [
            'receiver_id' => $parentUser->id,
            'message_text' => 'Good morning! Here is an update on your child.',
        ])->assertOk();

        Notification::assertSentTo($parentUser, DirectMessagePush::class, function (DirectMessagePush $notification) use ($teacherUser, $parentUser) {
            $webPush = $notification->toWebPush($parentUser, $notification)->toArray();
            $this->assertStringContainsString('Ms.Elena Santos', $webPush['title']);
            // Ensure private chat message text is NOT leaked on phone lock screen
            $this->assertStringNotContainsString('Good morning! Here is an update', $webPush['body']);
            $this->assertStringContainsString('teacher_id=' . $teacherUser->id, $webPush['data']['url']);
            return true;
        });

        // 2. Parent replies to Teacher
        $this->actingAs($parentUser)->postJson(route('parent.messages.store'), [
            'receiver_id' => $teacherUser->id,
            'message_text' => 'Thank you very much Teacher Elena!',
        ])->assertOk();

        \Carbon\Carbon::setTestNow();

        Notification::assertSentTo($teacherUser, DirectMessagePush::class, function (DirectMessagePush $notification) use ($teacherUser, $parentUser) {
            $webPush = $notification->toWebPush($teacherUser, $notification)->toArray();
            $this->assertStringContainsString('Roberto Cruz', $webPush['title']);
            $this->assertStringNotContainsString('Thank you very much', $webPush['body']);
            $this->assertStringContainsString('parent_id=' . $parentUser->id, $webPush['data']['url']);
            return true;
        });
    }

    public function test_payment_posting_and_scheduled_fee_reminders_dispatch_privacy_safe_web_push(): void
    {
        Notification::fake();

        $sy = SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-03-31',
            'is_current' => true,
        ]);

        $studentUser = User::factory()->create(['role' => 'student']);
        $parentUser = User::factory()->create(['role' => 'parent']);
        $cashierUser = User::factory()->create(['role' => 'admin']);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'student_number' => 'CCA-2026-9901',
            'lrn' => '109988776655',
            'first_name' => 'Gabriel',
            'last_name' => 'Mendoza',
            'grade_level' => 'Grade 4',
            'enrollment_status' => 'enrolled',
            'school_year_id' => $sy->id,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Maria',
            'last_name' => 'Mendoza',
            'email' => $parentUser->email,
        ]);
        $student->parents()->attach($parentRecord->id, ['relationship' => 'Mother']);

        $parentUser->updatePushSubscription('https://fcm.googleapis.com/fcm/send/maria-phone', 'pub', 'auth');
        $studentUser->updatePushSubscription('https://fcm.googleapis.com/fcm/send/gabriel-phone', 'pub2', 'auth2');

        $feeStructure = FeeStructure::create([
            'name' => 'Grade 4 Tuition Fee',
            'grade_level' => 'Grade 4',
            'school_year_id' => $sy->id,
            'amount' => 15000.00,
            'fee_type' => 'tuition',
            'is_active' => true,
        ]);

        $fee = StudentFee::create([
            'student_id' => $student->id,
            'fee_structure_id' => $feeStructure->id,
            'school_year_id' => $sy->id,
            'total_amount' => 15000.00,
            'amount_paid' => 0.00,
            'balance' => 15000.00,
            'status' => 'unpaid',
            'due_date' => now()->addDays(2)->toDateString(),
        ]);

        // 1. Post a payment and verify PaymentReceivedPush
        $postingService = app(PaymentPostingService::class);
        $postingService->postPayment([
            'student_id' => $student->id,
            'student_fee_id' => $fee->id,
            'amount' => 5000.00,
            'payment_method' => 'cash',
            'or_number' => '887766',
        ], $cashierUser);

        Notification::assertSentTo($parentUser, PaymentReceivedPush::class, function (PaymentReceivedPush $n) use ($parentUser) {
            $payload = $n->toWebPush($parentUser, $n)->toArray();
            $this->assertStringNotContainsString('5,000', $payload['body']);
            $this->assertStringNotContainsString('10,000', $payload['body']);
            $this->assertStringContainsString('OR #887766', $payload['body']);
            return true;
        });

        // 2. Run scheduled fee due reminders and verify deduplication
        $this->artisan('cca:send-fee-reminders')
            ->assertExitCode(0);

        Notification::assertSentToTimes($parentUser, FeeDueReminderPush::class, 1);

        // Running a second time on the same day must NOT send a duplicate push
        $this->artisan('cca:send-fee-reminders')
            ->assertExitCode(0);

        Notification::assertSentToTimes($parentUser, FeeDueReminderPush::class, 1);
    }

    public function test_admin_test_push_endpoint_is_protected_by_role_middleware(): void
    {
        $studentUser = User::factory()->create(['role' => 'student']);
        $adminUser = User::factory()->create(['role' => 'admin']);

        $this->actingAs($studentUser)
            ->postJson('/admin/test-push')
            ->assertStatus(403);

        $this->actingAs($adminUser)
            ->postJson('/admin/test-push', ['user_id' => $studentUser->id])
            ->assertStatus(422); // 0 subscriptions
    }

    public function test_fee_assessment_and_announcements_and_portal_views_integrate_cleanly(): void
    {
        Notification::fake();

        $sy = SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-03-31',
            'is_current' => true,
        ]);

        FeeStructure::create([
            'name' => 'Grade 5 Annual Tuition',
            'grade_level' => 'Grade 5',
            'school_year_id' => $sy->id,
            'amount' => 18000.00,
            'fee_type' => 'tuition',
            'is_active' => true,
        ]);

        $adminUser = User::factory()->create(['role' => 'admin']);
        $studentUser = User::factory()->create(['role' => 'student']);
        $parentUser = User::factory()->create(['role' => 'parent']);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'student_number' => 'CCA-2026-9902',
            'lrn' => '109988776699',
            'first_name' => 'Sophia',
            'last_name' => 'Reyes',
            'grade_level' => 'Grade 5',
            'enrollment_status' => 'enrolled',
            'school_year_id' => $sy->id,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Carlos',
            'last_name' => 'Reyes',
            'email' => $parentUser->email,
        ]);
        $student->parents()->attach($parentRecord->id, ['relationship' => 'Father']);

        $parentUser->updatePushSubscription('https://fcm.googleapis.com/fcm/send/carlos-phone', 'pub', 'auth');
        $studentUser->updatePushSubscription('https://fcm.googleapis.com/fcm/send/sophia-phone', 'pub2', 'auth2');

        // 1. Fee Assessment dispatches NewBillingStatementPush
        $manager = app(FeeAssessmentManager::class);
        $result = $manager->assessStudent($student, $sy->id);
        $this->assertTrue($result['success']);

        Notification::assertSentTo($parentUser, NewBillingStatementPush::class);
        Notification::assertSentTo($studentUser, NewBillingStatementPush::class);

        // 2. Announcement publish dispatches GeneralAnnouncementPush
        $this->actingAs($adminUser)->post(route('admin.announcements.store'), [
            'title' => 'Foundation Day Celebration Schedule',
            'content' => 'All students and parents are invited to Foundation Day.',
            'target_audience' => 'all',
            'is_published' => 1,
        ])->assertRedirect(route('admin.announcements.index'));

        Notification::assertSentTo($parentUser, GeneralAnnouncementPush::class);
        Notification::assertSentTo($studentUser, GeneralAnnouncementPush::class);

        // 3. Verify general portal views do NOT show the widget (confined to Settings only)
        $this->actingAs($parentUser)
            ->get(route('parent.payments.index'))
            ->assertOk()
            ->assertSee('manifest.json', false)
            ->assertDontSee('cca-pwa-push-widget', false);

        // 4. Verify Settings view renders the PWA subscription widget cleanly
        $this->actingAs($parentUser)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('cca-pwa-push-widget', false)
            ->assertSee('urlBase64ToUint8Array', false);
    }
}
