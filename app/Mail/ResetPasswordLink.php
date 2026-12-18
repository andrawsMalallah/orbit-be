<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The "Forgot password?" email. Sent in place of Laravel's own, so it carries the site's name. */
class ResetPasswordLink extends Mailable
{
    public function __construct(
        public readonly string $resetUrl,
        public readonly int $minutesValid,
        public readonly string $siteName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[{$this->siteName}] Choose a new password",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.reset-password-link',
            text: 'mail.reset-password-link-text',
        );
    }
}
