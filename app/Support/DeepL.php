<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Minimal client for DeepL's /v2/translate endpoint (https://developers.deepl.com/docs/api-reference/translate). */
final class DeepL
{
    public static function configured(): bool
    {
        return filled(config('services.deepl.key'));
    }

    /**
     * Translates every value into $to; with $from null DeepL detects the source language of each text.
     * With $html, tags are kept and only their text is translated.
     *
     * @param  array<string, string>  $texts
     * @return array<string, array{text: string, source: string}> the same keys: translation and (lower-case) source language
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public static function translate(array $texts, ?string $from, string $to, bool $html = false): array
    {
        if ($texts === []) {
            return [];
        }

        $key = (string) config('services.deepl.key');
        // Free-plan keys end in ":fx" and use their own host.
        $host = str_ends_with($key, ':fx') ? 'https://api-free.deepl.com' : 'https://api.deepl.com';

        $response = Http::withHeaders(['Authorization' => 'DeepL-Auth-Key '.$key])
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(30)
            ->retry(2, 1000, fn ($e) => $e instanceof ConnectionException
                || ($e instanceof RequestException && in_array($e->response->status(), [429, 500, 502, 503, 504], true)))
            ->post($host.'/v2/translate', array_filter([
                'text' => array_values($texts),
                'source_lang' => $from ? strtoupper($from) : null,
                'target_lang' => self::targetLanguage($to),
                'tag_handling' => $html ? 'html' : null,
            ]))
            ->throw();

        $translations = (array) $response->json('translations');
        $valid = count($translations) === count($texts) && ! array_filter($translations, fn ($t) => ! is_string($t['text'] ?? null));
        if (! $valid) {
            throw new RuntimeException('DeepL returned an unexpected response.');
        }

        return array_combine(array_keys($texts), array_map(fn (array $t) => [
            'text' => $t['text'],
            'source' => strtolower(substr((string) ($t['detected_source_language'] ?? $from), 0, 2)),
        ], $translations));
    }

    /** DeepL wants a regional variant when translating into English. */
    private static function targetLanguage(string $locale): string
    {
        return $locale === 'en' ? 'EN-US' : strtoupper($locale);
    }
}
