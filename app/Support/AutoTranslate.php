<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Machine translation of content with DeepL after it is saved. Content may be written in any
 * supported language: DeepL detects it, and the other language(s) are stored in `translations`
 * ({locale: {field: value}}). Translations are never edited by hand: they follow the written text.
 */
final class AutoTranslate
{
    /** Bump to re-translate all stored content once (content:translate runs at deploy). */
    public const VERSION = 2;

    private static bool $paused = false;

    public static function enabled(): bool
    {
        return ! self::$paused && DeepL::configured();
    }

    /**
     * Filled fields that have no translation in any language yet.
     *
     * @param  array<string, mixed>  $base  values as written
     * @param  array<string, array<string, mixed>>  $translations  {locale: {field: value}}
     * @return list<string>
     */
    public static function pending(array $base, array $translations): array
    {
        $done = array_merge(...array_values(array_map(fn ($values) => array_filter((array) $values, 'filled'), $translations ?: [[]])));

        return array_keys(array_filter($base, fn ($value, $field) => filled($value) && ! array_key_exists($field, $done), ARRAY_FILTER_USE_BOTH));
    }

    /**
     * Removes $fields from every language, so changed text is never shown with an outdated translation.
     *
     * @param  array<string, array<string, string>>  $translations
     * @param  list<string>  $fields
     * @return array<string, array<string, string>>
     */
    public static function forget(array $translations, array $fields): array
    {
        return array_filter(array_map(fn ($values) => array_diff_key((array) $values, array_flip($fields)), $translations));
    }

    /** Translates once the response has been sent, so saving stays fast. */
    public static function later(callable $callback): void
    {
        \Illuminate\Support\defer(function () use ($callback) {
            try {
                $callback();
            } catch (Throwable $e) {
                Log::warning('Auto translation failed', ['error' => $e->getMessage()]);
            }
        });
    }

    /**
     * Translates the model's $fields and stores them. Returns how many fields were translated.
     *
     * @param  list<string>  $fields
     */
    public static function model(Model $model, array $fields): int
    {
        $source = array_filter(Arr::only($model->only($model::TRANSLATABLE), $fields), 'filled');
        $translated = self::translate($source, defined($model::class.'::RICH_TEXT') ? $model::RICH_TEXT : []);

        $fresh = $model->fresh();
        if (! $fresh) {
            return 0;
        }
        // Skip fields whose text was changed again while DeepL was working.
        $current = array_keys(array_filter($source, fn ($value, $field) => $fresh->{$field} === $value, ARRAY_FILTER_USE_BOTH));
        [$all, $count] = self::merge($fresh->translations ?? [], $translated, $current);
        if (! $count) {
            return 0;
        }

        $fresh->translations = $all;
        self::quietly(fn () => $fresh->save());

        return $count;
    }

    /**
     * Translates the settings in $fields (Setting::TRANSLATABLE) and stores them.
     *
     * @param  list<string>  $fields
     */
    public static function settings(array $fields): int
    {
        $source = array_filter(Arr::only(Setting::allValues(), array_intersect($fields, Setting::TRANSLATABLE)), 'filled');
        $translated = self::translate($source, []);

        $values = Setting::allValues();
        $current = array_keys(array_filter($source, fn ($value, $field) => $values[$field] === $value, ARRAY_FILTER_USE_BOTH));
        [$all, $count] = self::merge(Setting::translations(), $translated, $current);
        if (! $count) {
            return 0;
        }

        self::quietly(fn () => Setting::put(['translations' => $all]));

        return $count;
    }

    /**
     * Replaces every language copy of the translated $fields with the new translations.
     *
     * @param  array<string, array<string, string>>  $all
     * @param  array<string, array<string, string>>  $translated
     * @param  list<string>  $fields
     * @return array{0: array<string, array<string, string>>, 1: int}
     */
    private static function merge(array $all, array $translated, array $fields): array
    {
        $translated = array_filter(array_map(fn ($values) => Arr::only($values, $fields), $translated));
        $done = array_keys(array_merge(...array_values($translated ?: [[]])));
        $all = self::forget($all, $done);
        foreach ($translated as $locale => $values) {
            $all[$locale] = array_merge($all[$locale] ?? [], $values);
        }

        return [$all, count($done)];
    }

    /**
     * Detects each value's language and translates it into the other supported language(s).
     * Rich-text fields keep their HTML; empty results are dropped.
     *
     * @param  array<string, string>  $values
     * @param  list<string>  $richFields
     * @return array<string, array<string, string>> {locale: {field: translation}}
     */
    private static function translate(array $values, array $richFields): array
    {
        [$default, $secondary] = [Locales::default(), Locales::secondary()];
        $groups = [false => array_diff_key($values, array_flip($richFields)), true => Arr::only($values, $richFields)];

        $result = [];
        $toDefault = [false => [], true => []];
        foreach ($groups as $html => $texts) {
            // Most content is written in the default language, so one request usually covers it.
            foreach (DeepL::translate($texts, null, $secondary, (bool) $html) as $field => $t) {
                if ($t['source'] !== $secondary) {
                    $result[$secondary][$field] = $t['text'];
                }
                if ($t['source'] !== $default) {
                    $toDefault[$html][$field] = $texts[$field];
                }
            }
        }
        foreach ($toDefault as $html => $texts) {
            foreach (DeepL::translate($texts, null, $default, (bool) $html) as $field => $t) {
                $result[$default][$field] = $t['text'];
            }
        }

        return array_filter(array_map(fn ($fields) => array_filter(array_map('trim', $fields), 'filled'), $result));
    }

    /** Writes made by the translator itself must not trigger another translation. */
    private static function quietly(callable $callback): mixed
    {
        $previous = self::$paused;
        self::$paused = true;
        try {
            return $callback();
        } finally {
            self::$paused = $previous;
        }
    }
}
