<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class NewBillingStatementPush extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $studentName = 'Learner',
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
     */
    public function toWebPush(mixed $notifiable, mixed $notification): WebPushMessage
    {
        return (new WebPushMessage())
            ->title('e-CCA: New Billing Statement')
            ->icon('/images/icons/icon-192x192.png')
            ->badge('/images/icons/icon-192x192.png')
            ->body("A new billing assessment is available for {$this->studentName}. Open the portal for details.")
            ->action('Open Portal', 'open_url')
            ->data([
                'url'      => $this->actionUrl,
                'category' => 'billing',
            ]);
    }
}

