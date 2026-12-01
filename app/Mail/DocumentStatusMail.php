<?php

namespace App\Mail;

use App\Models\DocumentRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DocumentStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public DocumentRequest $document;
    public string $recipientName;
    public string $studentName;
    public string $statusTitle;

    /**
     * Create a new message instance.
     */
    public function __construct(
        DocumentRequest $document,
        string $recipientName,
        string $studentName
    ) {
        $this->document = $document;
        $this->recipientName = $recipientName;
        $this->studentName = $studentName;

        $this->statusTitle = match ($document->status) {
            'ready'    => 'Ready for Pick-Up / Release',
            'released' => 'Official Document Released',
            'rejected' => 'Document Request Declined',
            default    => 'Request Status Updated to ' . ucfirst($document->status),
        };
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[CCA Lipa] Document Request Update: {$this->statusTitle} — {$this->studentName}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.document-status',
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
