<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Fills the secondary-language copy of content with DeepL after it is saved in the default
 * language. Translations are never edited by hand: they always follow the default-language text.
 */
final class AutoTranslate
{
    private static bool $paused = false;

    public static function enabled(): bool
    {
        return ! self::$paused && DeepL::configured();
    }

    /**
     * Fields filled in the default language that have no translation yet.
     *
     * @param  array<string, mixed>  $base  default-language values of the translatable fields
     * @param  array<string, mixed>  $translated  secondary-language values
     * @return list<string>
     */
    public static function pending(array $base, array $translated): array
    {
        return array_keys(array_filter($base, fn ($value, $field) => filled($value) && blank($translated[$field] ?? null), ARRAY_FILTER_USE_BOTH));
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

    /** Translates $fields once the response has been sent, so saving stays fast. */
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
     * Translates the model's $fields and stores them. Returns how many were stored.
     *
     * @param  list<string>  $fields
     */
    public static function model(Model $model, array $fields): int
    {
        $source = array_filter(Arr::only($model->only($model::TRANSLATABLE), $fields), 'filled');
        $translated = self::translate($source, defined($model::class.'::RICH_TEXT') ? $model::RICH_TEXT : []);

        $fresh = $model->fresh();
        // Skip fields whose default-language text was changed again while DeepL was working.
        $translated = array_filter($translated, fn ($value, $field) => $fresh && $fresh->{$field} === $source[$field], ARRAY_FILTER_USE_BOTH);
        if (! $translated) {
            return 0;
        }

        $locale = Locales::secondary();
        $all = $fresh->translations ?? [];
        $all[$locale] = array_merge($all[$locale] ?? [], $translated);
        $fresh->translations = $all;
        self::quietly(fn () => $fresh->save());

        return count($translated);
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

        $current = Setting::allValues();
        $translated = array_filter($translated, fn ($value, $field) => $current[$field] === $source[$field], ARRAY_FILTER_USE_BOTH);
        if (! $translated) {
            return 0;
        }

        $locale = Locales::secondary();
        $all = Setting::translations();
        $all[$locale] = array_merge($all[$locale] ?? [], $translated);
        self::quietly(fn () => Setting::put(['translations' => $all]));

        return count($translated);
    }

    /**
     * Default language → secondary language. Rich-text fields keep their HTML; empty results are dropped.
     *
     * @param  array<string, string>  $values
     * @param  list<string>  $richFields
     * @return array<string, string>
     */
    private static function translate(array $values, array $richFields): array
    {
        [$from, $to] = [Locales::default(), Locales::secondary()];
        $rich = Arr::only($values, $richFields);
        $plain = array_diff_key($values, $rich);

        $translated = DeepL::translate($plain, $from, $to) + DeepL::translate($rich, $from, $to, html: true);

        return array_filter(array_map('trim', $translated), 'filled');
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
