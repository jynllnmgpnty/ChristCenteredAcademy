<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class GeneralNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $emailSubject;
    public string $headline;
    public string $bodyMessage;
    public string $recipientName;
    public ?string $actionUrl;
    public ?string $actionText;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $emailSubject,
        string $headline,
        string $bodyMessage,
        string $recipientName = 'CCA Parent / Guardian',
        ?string $actionUrl = null,
        ?string $actionText = null
    ) {
        $this->emailSubject = $emailSubject;
        $this->headline = $headline;
        $this->bodyMessage = $bodyMessage;
        $this->recipientName = $recipientName;
        $this->actionUrl = !empty($actionUrl) 
            ? (str_starts_with($actionUrl, 'http://') || str_starts_with($actionUrl, 'https://') ? $actionUrl : url($actionUrl)) 
            : null;
        $this->actionText = $actionText ?: 'Open Portal';
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[CCA Lipa] " . $this->emailSubject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.general-notification',
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}
