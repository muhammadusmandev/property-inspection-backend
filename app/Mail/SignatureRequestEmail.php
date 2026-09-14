<?php

namespace App\Mail;

use App\Models\Report;
use App\Models\ReportContact;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SignatureRequestEmail extends Mailable
{
    use Queueable, SerializesModels;

    public string $signatureUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Report $report,
        public ReportContact $contact,
    ) {
        $this->signatureUrl = rtrim(
            config('app.frontend_url'),
            '/'
        ) . '/report-signature/' . $this->contact->signature_token;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Inspection Report - Signature Required',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.signature-request',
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
