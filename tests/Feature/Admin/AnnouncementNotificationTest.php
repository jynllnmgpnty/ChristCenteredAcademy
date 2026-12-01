<?php

namespace Tests\Feature\Admin;

use App\Jobs\SendAnnouncementParentEmailsJob;
use App\Mail\GeneralNotificationMail;
use App\Models\Announcement;
use App\Models\ParentRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AnnouncementNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_announcement_is_emailed_to_parents(): void
    {
        Mail::fake();

        $admin = User::create([
            'name' => 'Announcement Admin',
            'email' => 'announcement-admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        ParentRecord::create([
            'first_name' => 'Test',
            'last_name' => 'Parent',
            'email' => 'parent@example.com',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'Important School Notice',
            'content' => 'Please review this important notice.',
            'target_audience' => 'all',
            'is_published' => '1',
        ]);

        $response->assertRedirect(route('admin.announcements.index'));
        Mail::assertSent(GeneralNotificationMail::class, function (GeneralNotificationMail $mail): bool {
            return $mail->headline === 'Important School Notice'
                && $mail->recipientName === 'Test Parent';
        });
    }

    public function test_published_announcement_queues_parent_email_job_on_database_queue(): void
    {
        Queue::fake();
        Mail::fake();
        config(['queue.default' => 'database']);

        $admin = User::create([
            'name' => 'Announcement Admin',
            'email' => 'announcement-queue-admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        ParentRecord::create([
            'first_name' => 'First',
            'last_name' => 'Parent',
            'email' => 'parent1@example.com',
        ]);

        ParentRecord::create([
            'first_name' => 'Duplicate',
            'last_name' => 'Parent',
            'email' => 'PARENT1@example.com',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'Queued Bulletin',
            'content' => 'Sent via queued background job.',
            'target_audience' => 'all',
            'is_published' => '1',
        ]);

        $response->assertRedirect(route('admin.announcements.index'));
        Queue::assertPushed(SendAnnouncementParentEmailsJob::class);
        Mail::assertNothingSent();

        // Execute job directly and confirm deduplicated email delivery
        $announcement = Announcement::where('title', 'Queued Bulletin')->firstOrFail();
        (new SendAnnouncementParentEmailsJob($announcement->id))->handle();
        Mail::assertSent(GeneralNotificationMail::class, 1);
    }
}
