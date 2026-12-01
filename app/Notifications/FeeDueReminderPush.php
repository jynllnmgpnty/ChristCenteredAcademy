<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class FeeDueReminderPush extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $studentName = 'your child',
        public string $actionUrl = '/parent/payments'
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
     * Note: Excludes specific debt/balance figures on lock screen per R.A. 10173.
     */
    public function toWebPush(mixed $notifiable, mixed $notification): WebPushMessage
    {
        return (new WebPushMessage())
            ->title('e-CCA: Tuition & Billing Reminder')
            ->icon('/images/icons/icon-192x192.png')
            ->badge('/images/icons/icon-192x192.png')
            ->body("Tuition payment advisory for {$this->studentName}. Open the portal to review your schedule.")
            ->action('View Billing', 'open_url')
            ->data([
                'url'      => $this->actionUrl,
                'category' => 'billing',
            ]);
    }
}

