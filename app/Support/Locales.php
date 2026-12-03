<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Languages of the public site. Content is written in the default language (Settings →
 * General) and may be translated into the other one; missing translations fall back.
 */
final class Locales
{
    public const SUPPORTED = ['en' => 'English', 'id' => 'Bahasa Indonesia'];

    public static function default(): string
    {
        $locale = Setting::get('default_language');

        return self::isSupported($locale) ? $locale : 'en';
    }

    /** The language content is translated into. */
    public static function secondary(): string
    {
        return (string) array_key_first(array_diff_key(self::SUPPORTED, [self::default() => true]));
    }

    public static function isSupported(mixed $locale): bool
    {
        return is_string($locale) && array_key_exists($locale, self::SUPPORTED);
    }

    /** Public URL of a path in a language: the default language has no prefix. */
    public static function url(string $locale, string $path = ''): string
    {
        $path = trim($path, '/');
        $prefix = $locale === self::default() ? '' : $locale;

        return url(trim($prefix.'/'.$path, '/') ?: '/');
    }
}
