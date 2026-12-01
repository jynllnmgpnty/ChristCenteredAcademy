<?php

namespace App\Mail;

use App\Models\ParentRecord;
use App\Models\Student;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ParentAccountAlreadyActiveMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public ?Student $student;
    public ?ParentRecord $parentRecord;
    public string $resetUrl;
    public string $loginUrl;
    public string $recipientName;

    /**
     * Create a new message instance.
     */
    public function __construct(
        User $user,
        string $resetUrl,
        ?Student $student = null,
        ?ParentRecord $parentRecord = null
    ) {
        $this->user = $user;
        $this->resetUrl = $resetUrl;
        $this->student = $student;
        $this->parentRecord = $parentRecord;
        $this->recipientName = $parentRecord?->full_name ?: $user->name;
        $this->loginUrl = route('login', ['portal' => 'parent']);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $childName = $this->student ? " — {$this->student->full_name}" : '';
        return new Envelope(
            subject: "[e-CCA Lipa] Your Parent Portal Account is Already Active{$childName}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.parent-account-already-active',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}

