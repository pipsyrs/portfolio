<?php

namespace App\Mail;

use App\Models\Setting;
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
            subject: '['.$this->siteName.'] '.($this->topic ?: __('mail.contact.subject', ['name' => $this->senderName])),
        );
    }

    public function content(): Content
    {
        $brand = (string) Setting::get('accent_color');
        $brand = preg_match('/^#[0-9A-Fa-f]{6}$/', $brand) ? strtoupper($brand) : '#4F46E5';

        return new Content(
            view: 'mail.contact-message-html',
            text: 'mail.contact-message',
            with: [
                'brand' => $brand,
                // The site lightens the brand on its dark theme; mirror that for links and accents.
                'accent' => self::mix($brand, '#FFFFFF', 0.45),
                'siteUrl' => url('/'),
                'sentAt' => now()->locale(app()->getLocale())->translatedFormat('j M Y, H:i T'),
                'replyUrl' => 'mailto:'.$this->senderEmail.'?subject='.rawurlencode('Re: '.($this->topic ?: $this->siteName)),
            ],
        );
    }

    /** $from blended towards $to by $amount (0–1), as #RRGGBB. */
    private static function mix(string $from, string $to, float $amount): string
    {
        [$a, $b] = [sscanf($from, '#%02x%02x%02x'), sscanf($to, '#%02x%02x%02x')];

        return vsprintf('#%02X%02X%02X', array_map(fn ($x, $y) => (int) round($x + ($y - $x) * $amount), $a, $b));
    }
}
