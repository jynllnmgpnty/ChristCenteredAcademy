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

class DualAccountActivationMail extends Mailable
{
    use Queueable, SerializesModels;

    public Student $student;
    public User $studentUser;
    public ?string $studentPassword;
    public ParentRecord $parentRecord;
    public User $parentUser;
    public ?string $parentPassword;
    public bool $isParentNew;
    public string $studentLoginUrl;
    public string $parentLoginUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(
        Student $student,
        User $studentUser,
        ?string $studentPassword = null,
        ParentRecord $parentRecord = null,
        User $parentUser = null,
        ?string $parentPassword = null,
        bool $isParentNew = true
    ) {
        $this->student = $student;
        $this->studentUser = $studentUser;
        $this->studentPassword = $studentPassword;
        $this->parentRecord = $parentRecord ?: new ParentRecord(['first_name' => 'Parent', 'last_name' => 'Guardian']);
        $this->parentUser = $parentUser ?: new User(['name' => 'Parent Guardian']);
        $this->parentPassword = $parentPassword;
        $this->isParentNew = $isParentNew;

        $this->studentLoginUrl = route('login', ['portal' => 'student']);
        $this->parentLoginUrl = route('login', ['portal' => 'parent']);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[e-CCA Lipa] Official Portal Account Activation — {$this->student->full_name} & Parent Access",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.dual-account-activation',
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
