<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class NewAssignmentPush extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $studentName,
        public string $subjectName,
        public string $assignmentTitle,
        public string $typeLabel = 'Assignment',
        public ?string $dueDate = null,
        public string $actionUrl = '/parent/dashboard'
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
        $dueText = $this->dueDate ? " (Due: {$this->dueDate})" : "";

        return (new WebPushMessage())
            ->title("e-CCA: New {$this->typeLabel} for {$this->studentName}")
            ->icon('/images/icons/icon-192x192.png')
            ->badge('/images/icons/icon-192x192.png')
            ->body("{$this->subjectName}: {$this->assignmentTitle}{$dueText}")
            ->action('View Task', 'open_url')
            ->data([
                'url'      => $this->actionUrl,
                'category' => 'academic',
            ]);
    }
}

