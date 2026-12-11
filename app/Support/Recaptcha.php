<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Google reCAPTCHA v3 (https://developers.google.com/recaptcha/docs/v3). Off until both keys are set in .env. */
final class Recaptcha
{
    private const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    public static function enabled(): bool
    {
        return filled(config('services.recaptcha.site_key')) && filled(config('services.recaptcha.secret_key'));
    }

    /** Public key for the browser; null while reCAPTCHA is off. */
    public static function siteKey(): ?string
    {
        return self::enabled() ? (string) config('services.recaptcha.site_key') : null;
    }

    /**
     * Whether the browser's token for $action is valid and scored as human enough. Always true
     * while reCAPTCHA is off; false when Google cannot be reached (fail closed).
     */
    public static function passes(mixed $token, string $action, ?string $ip = null): bool
    {
        if (! self::enabled()) {
            return true;
        }
        if (! is_string($token) || $token === '' || strlen($token) > 4096) {
            return false;
        }

        try {
            $result = Http::asForm()->acceptJson()->connectTimeout(3)->timeout(5)
                ->post(self::VERIFY_URL, array_filter([
                    'secret' => (string) config('services.recaptcha.secret_key'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]))
                ->throw()->json();
        } catch (Throwable $e) {
            Log::warning('reCAPTCHA verification failed', ['error' => $e->getMessage()]);

            return false;
        }

        return ($result['success'] ?? false) === true
            && ($result['action'] ?? null) === $action
            && (float) ($result['score'] ?? 0) >= (float) config('services.recaptcha.min_score', 0.5);
    }
}
