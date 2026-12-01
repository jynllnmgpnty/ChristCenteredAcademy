<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class DirectMessagePush extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $senderName,
        public string $senderRoleLabel = 'Faculty',
        public string $actionUrl = '/parent/messages'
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
     * Note: Keeps private chat content off the phone lock screen (R.A. 10173).
     */
    public function toWebPush(mixed $notifiable, mixed $notification): WebPushMessage
    {
        return (new WebPushMessage())
            ->title("e-CCA Chat: {$this->senderName}")
            ->icon('/images/icons/icon-192x192.png')
            ->badge('/images/icons/icon-192x192.png')
            ->body("New message from {$this->senderName} ({$this->senderRoleLabel}). Tap to open the conversation.")
            ->action('Reply in Portal', 'open_url')
            ->data([
                'url'      => $this->actionUrl,
                'category' => 'message',
            ]);
    }
}

