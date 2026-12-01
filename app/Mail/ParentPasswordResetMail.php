<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ParentPasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $resetUrl;
    public string $recipientName;
    public ?string $studentName;
    public ?string $studentNumber;

    /**
     * Create a new message instance.
     */
    public function __construct(
        User $user,
        string $token,
        string $recipientName = 'Parent / Guardian',
        ?string $studentName = null,
        ?string $studentNumber = null
    ) {
        $this->user = $user;
        $this->recipientName = $recipientName;
        $this->studentName = $studentName ?: ($user->isStudent() ? $user->name : null);
        $this->studentNumber = $studentNumber ?: $user->student_id_number;

        // Build reset link with token and email / student ID
        $resetIdentifier = $user->email ?: $user->student_id_number;
        $this->resetUrl = route('password.reset', [
            'token' => $token,
            'email' => $resetIdentifier,
        ]);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = $this->studentName
            ? "[CCA Lipa] Password Reset Request for Student {$this->studentName}"
            : "[CCA Lipa] Portal Password Reset Request";

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.parent-password-reset',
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
