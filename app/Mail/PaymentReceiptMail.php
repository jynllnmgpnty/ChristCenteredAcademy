<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public Payment $payment;
    public string $recipientName;
    public string $studentName;
    public string $studentNumber;

    /**
     * Create a new message instance.
     */
    public function __construct(
        Payment $payment,
        string $recipientName,
        string $studentName,
        string $studentNumber
    ) {
        $this->payment = $payment;
        $this->recipientName = $recipientName;
        $this->studentName = $studentName;
        $this->studentNumber = $studentNumber;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $or = $this->payment->or_number ? " (OR #{$this->payment->or_number})" : "";
        return new Envelope(
            subject: "[CCA Lipa] Official Tuition Payment Receipt{$or} — {$this->studentName}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-receipt',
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
