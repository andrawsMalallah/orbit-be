<?php

namespace App\Mail;

use App\Models\Message;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the owner that a visitor sent a message. Replying answers the visitor. */
class NewContactMessage extends Mailable
{
    public function __construct(
        public readonly Message $contactMessage,
        public readonly string $siteName,
    ) {}

    public function envelope(): Envelope
    {
        $topic = $this->contactMessage->subject ?: 'New message';

        return new Envelope(
            replyTo: [new Address($this->contactMessage->email, $this->contactMessage->name)],
            subject: "[{$this->siteName}] {$topic} from {$this->contactMessage->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.new-contact-message',
            text: 'mail.new-contact-message-text',
        );
    }
}
