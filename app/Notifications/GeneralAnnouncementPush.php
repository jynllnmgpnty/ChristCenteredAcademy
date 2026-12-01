<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class GeneralAnnouncementPush extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $headline,
        public string $actionUrl = '/announcements'
    ) {
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        return [WebPushChannel::class];
    }

    /**
     * Get the web push representation of the notification.
     */
    public function toWebPush(mixed $notifiable, mixed $notification): WebPushMessage
    {
        $cleanTitle = Str::limit(trim($this->headline), 90);

        return (new WebPushMessage())
            ->title('e-CCA School Announcement')
            ->icon('/images/icons/icon-192x192.png')
            ->badge('/images/icons/icon-192x192.png')
            ->body("{$cleanTitle} — Tap to view the full school bulletin.")
            ->action('Read Bulletin', 'open_url')
            ->data([
                'url'      => $this->actionUrl,
                'category' => 'announcement',
            ]);
    }
}

