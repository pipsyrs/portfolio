<?php

namespace App\Models\Concerns;

use App\Support\AutoTranslate;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;

/**
 * Per-language copies of the fields in the model's TRANSLATABLE constant, stored in a
 * `translations` JSON column as {locale: {field: value}}. Base columns hold the default language.
 * With DeepL configured, missing or outdated translations are filled after each save.
 */
trait HasTranslations
{
    protected static function bootHasTranslations(): void
    {
        static::saved(function (Model $model) {
            if (! AutoTranslate::enabled()) {
                return;
            }
            $locale = Locales::secondary();
            $fields = AutoTranslate::pending(
                $model->only($model::TRANSLATABLE),
                array_keys($model->getChanges()),
                $model->getOriginal('translations')[$locale] ?? [],
                $model->translations[$locale] ?? [],
            );
            if ($fields) {
                AutoTranslate::later(fn () => AutoTranslate::model($model, $fields));
            }
        });
    }

    public function initializeHasTranslations(): void
    {
        $this->mergeCasts(['translations' => 'array']);
    }

    /** The field in $locale, falling back to the base (default-language) value. */
    public function translate(string $field, string $locale): mixed
    {
        if ($locale !== Locales::default()) {
            $value = $this->translations[$locale][$field] ?? null;
            if (filled($value)) {
                return $value;
            }
        }

        return $this->{$field};
    }

    /** @return array<string, string> every translatable field, '' when not translated */
    public function translationValues(string $locale): array
    {
        $stored = $this->translations[$locale] ?? [];

        return array_map(fn ($field) => (string) ($stored[$field] ?? ''), array_combine(static::TRANSLATABLE, static::TRANSLATABLE));
    }

    /** Replace the translations of one language; empty values are dropped. */
    public function setTranslation(string $locale, array $values): static
    {
        $values = array_filter(
            array_intersect_key($values, array_flip(static::TRANSLATABLE)),
            fn ($value) => is_string($value) && trim($value) !== '',
        );

        $all = $this->translations ?? [];
        if ($values) {
            $all[$locale] = $values;
        } else {
            unset($all[$locale]);
        }
        $this->translations = $all ?: null;

        return $this;
    }

    /**
     * Validation for `translations.<field>`, derived from the base field's rules: always
     * optional, same type/length limits; rule objects (unique, enum…) are not carried over.
     *
     * @param  array<string, array<int, mixed>>  $rules
     * @return array<string, array<int, mixed>>
     */
    public static function translationRules(array $rules): array
    {
        $result = ['translations' => ['array']];
        foreach (static::TRANSLATABLE as $field) {
            $base = array_filter($rules[$field] ?? ['string'], fn ($rule) => is_string($rule) && ! in_array($rule, ['required', 'nullable'], true));
            $result["translations.{$field}"] = ['nullable', ...array_values($base)];
        }

        return $result;
    }
}
