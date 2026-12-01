<?php

namespace Tests\Feature\Admin;

use App\Mail\GeneralNotificationMail;
use App\Models\Message;
use App\Models\ParentRecord;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReminderDispatchTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Reminder Admin',
            'email' => 'reminder-admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);
    }

    private function createParent(string $email = 'parent@example.com'): ParentRecord
    {
        $user = User::create([
            'name' => 'Test Parent',
            'email' => $email,
            'password' => bcrypt('password'),
            'role' => 'parent',
            'is_active' => true,
        ]);

        return ParentRecord::create([
            'user_id' => $user->id,
            'first_name' => 'Test',
            'last_name' => 'Parent',
            'email' => $email,
        ]);
    }

    public function test_email_dispatch_sends_to_parent_and_records_delivery(): void
    {
        Mail::fake();
        $admin = $this->createAdmin();
        $this->createParent();

        $response = $this->actingAs($admin)->post(route('admin.reminders.dispatch'), [
            'type' => 'grades',
            'channel' => 'email',
        ]);

        $response->assertRedirect(route('admin.reminders.index'));
        Mail::assertSent(GeneralNotificationMail::class);
        $this->assertDatabaseHas('reminder_dispatch_logs', [
            'channel' => 'Email',
            'status' => 'delivered',
        ]);
    }

    public function test_disabled_email_setting_suppresses_email_dispatch(): void
    {
        Mail::fake();
        $admin = $this->createAdmin();
        $this->createParent();

        $this->actingAs($admin)->post(route('admin.reminders.settings'), [
        ]);

        $this->actingAs($admin)->post(route('admin.reminders.dispatch'), [
            'type' => 'grades',
            'channel' => 'email',
        ]);

        Mail::assertNothingSent();
        $this->assertDatabaseHas('reminder_dispatch_logs', [
            'channel' => 'Email',
            'status' => 'no_recipients',
        ]);
    }

    public function test_system_dispatch_creates_one_notification_without_direct_message_duplicate(): void
    {
        $admin = $this->createAdmin();
        $parent = $this->createParent();

        $this->actingAs($admin)->post(route('admin.reminders.dispatch'), [
            'type' => 'grades',
            'channel' => 'system',
        ]);

        $this->assertSame(1, SystemNotification::where('notifiable_id', $parent->user_id)->count());
        $this->assertSame(0, Message::where('receiver_id', $parent->user_id)->count());
    }
}
