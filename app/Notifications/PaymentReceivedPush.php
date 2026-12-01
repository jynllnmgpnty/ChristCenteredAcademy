<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class PaymentReceivedPush extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $studentName = 'Learner',
        public string $orNumber = '',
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
     * Note: Excludes exact monetary balances for lock-screen privacy (R.A. 10173).
     */
    public function toWebPush(mixed $notifiable, mixed $notification): WebPushMessage
    {
        $orLabel = $this->orNumber !== '' ? " (OR #{$this->orNumber})" : '';

        return (new WebPushMessage())
            ->title('e-CCA: Payment Received')
            ->icon('/images/icons/icon-192x192.png')
            ->badge('/images/icons/icon-192x192.png')
            ->body("Payment received for {$this->studentName}{$orLabel}. Open the portal for details.")
            ->action('Open Portal', 'open_url')
            ->data([
                'url'      => $this->actionUrl,
                'category' => 'billing',
            ]);
    }
}

