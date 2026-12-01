<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $temporaryPassword;
    public string $loginUrl;
    public ?string $recipientName;
    public ?string $studentName;
    public ?string $studentNumber;

    /**
     * Create a new message instance.
     */
    public function __construct(
        User $user,
        string $temporaryPassword,
        ?string $recipientName = null,
        ?string $studentName = null,
        ?string $studentNumber = null
    ) {
        $this->user = $user;
        $this->temporaryPassword = $temporaryPassword;
        $this->recipientName = $recipientName ?: $user->name;
        $this->studentName = $studentName;
        $this->studentNumber = $studentNumber ?: $user->student_id_number;

        // Resolve portal login URL based on role
        $this->loginUrl = match ($user->role) {
            'student' => route('login', ['portal' => 'student']),
            'parent'  => route('login', ['portal' => 'parent']),
            'teacher' => route('login', ['portal' => 'teacher']),
            default   => route('login', ['portal' => 'admin']),
        };
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = match ($this->user->role) {
            'student' => "[CCA Lipa] Student Portal Login Credentials — {$this->user->name}",
            'parent'  => "[CCA Lipa] Welcome to the e-CCA Parent Portal — Your Login Credentials",
            'teacher' => "[CCA Lipa] Faculty Portal Account Created — Your Temporary Credentials",
            default   => "[CCA Lipa] Administrative Account Activated — Your Temporary Credentials",
        };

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
            view: 'emails.account-credentials',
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
