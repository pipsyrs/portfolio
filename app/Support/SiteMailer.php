<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

/** Sends site mail (the contact form) through the SMTP server configured in Settings → Email. */
final class SiteMailer
{
    public const ENCRYPTION = ['tls' => 'STARTTLS (587)', 'ssl' => 'SSL/TLS (465)', 'none' => 'None'];

    private const MAILER = 'site';

    /** Ready when there is a recipient, an SMTP host and an address to send from. */
    public static function configured(): bool
    {
        $s = Setting::allValues();

        return filled($s['contact_email']) && filled($s['mail_host']) && self::senderAddress($s) !== null;
    }

    /**
     * The From address: the configured sender, else the SMTP username when it is an email.
     * It must belong to the SMTP account: providers reject or rewrite any other address, and
     * a visitor's own address would fail SPF/DMARC. The visitor is shown as the From name instead.
     */
    public static function senderAddress(array $s): ?string
    {
        foreach ([$s['mail_from_address'], $s['mail_username']] as $address) {
            if (filter_var($address, FILTER_VALIDATE_EMAIL)) {
                return $address;
            }
        }

        return null;
    }

    /** Sends to the contact email; $fromName is what the inbox shows as the sender. */
    public static function send(Mailable $mail, string $fromName): void
    {
        $s = Setting::allValues();

        self::register($s);
        // The recipient is the site owner: write the mail in the site's default language.
        $mail->from(self::senderAddress($s), $fromName)->locale(Locales::default());
        Mail::mailer(self::MAILER)->to($s['contact_email'])->send($mail);
    }

    public static function encryptPassword(string $password): string
    {
        return Crypt::encryptString($password);
    }

    private static function password(?string $stored): ?string
    {
        try {
            return filled($stored) ? Crypt::decryptString($stored) : null;
        } catch (DecryptException) {
            return null; // APP_KEY changed: the password must be entered again.
        }
    }

    /** (Re)defines the "site" mailer from the current settings; purge drops a mailer built from older ones. */
    private static function register(array $s): void
    {
        config(['mail.mailers.'.self::MAILER => [
            'transport' => 'smtp',
            'scheme' => $s['mail_encryption'] === 'ssl' ? 'smtps' : 'smtp',
            'host' => $s['mail_host'],
            'port' => (int) $s['mail_port'],
            'username' => $s['mail_username'] ?: null,
            'password' => self::password($s['mail_password']),
            'auto_tls' => $s['mail_encryption'] !== 'none',
            'require_tls' => $s['mail_encryption'] === 'tls',
            'timeout' => 15,
            'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST),
        ]]);
        Mail::purge(self::MAILER);
    }
}
