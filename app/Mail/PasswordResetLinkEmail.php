<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordResetLinkEmail extends Mailable
{
    use Queueable, SerializesModels;

    public string $resetUrl;

    public string $userName;

    public function __construct(
        public $user,
        string $token
    ) {
        $this->userName = $user->name;

        $this->resetUrl = rtrim(
            config('app.frontend_url'),
            '/'
        ) . '/inspector/auth/reset-password?' . http_build_query([
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reset Your Inspexly Password'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.password-reset-link'
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
