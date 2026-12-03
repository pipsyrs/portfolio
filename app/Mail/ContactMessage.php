<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A message from the landing page contact form; replies go straight to the visitor. */
class ContactMessage extends Mailable
{
    public function __construct(
        public readonly string $senderName,
        public readonly string $senderEmail,
        public readonly string $topic,
        public readonly string $body,
        public readonly string $siteName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->senderEmail, $this->senderName)],
            subject: '['.$this->siteName.'] '.($this->topic ?: 'New message from '.$this->senderName),
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.contact-message');
    }
}
