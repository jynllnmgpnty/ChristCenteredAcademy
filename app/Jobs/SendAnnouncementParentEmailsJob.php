<?php

namespace App\Jobs;

use App\Mail\GeneralNotificationMail;
use App\Models\Announcement;
use App\Models\ParentRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendAnnouncementParentEmailsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    /**
     * Create a new queued broadcast job for parent announcement emails.
     */
    public function __construct(public int $announcementId)
    {
    }

    /**
     * Broadcast the published announcement email to deduplicated parent/guardian addresses.
     */
    public function handle(): void
    {
        $announcement = Announcement::find($this->announcementId);
        if (
            !$announcement
            || !$announcement->is_published
            || !in_array($announcement->target_audience, ['all', 'students'], true)
        ) {
            return;
        }

        $sentEmails = [];

        ParentRecord::with('user')->chunkById(50, function ($parents) use ($announcement, &$sentEmails): void {
            foreach ($parents as $parent) {
                $email = $parent->user?->email ?: $parent->email;
                $emailKey = strtolower(trim((string) $email));
                if (!$emailKey || isset($sentEmails[$emailKey])) {
                    continue;
                }
                $sentEmails[$emailKey] = true;

                try {
                    Mail::to($emailKey)->send(new GeneralNotificationMail(
                        emailSubject: 'New School Announcement',
                        headline: $announcement->title,
                        bodyMessage: strip_tags($announcement->content),
                        recipientName: trim($parent->first_name . ' ' . $parent->last_name) ?: 'CCA Parent / Guardian',
                        actionUrl: route('announcements'),
                        actionText: 'View Announcements'
                    ));
                } catch (\Throwable $exception) {
                    Log::error('Failed to send announcement email to parent.', [
                        'announcement_id' => $announcement->id,
                        'recipient' => $emailKey,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
        });
    }
}

