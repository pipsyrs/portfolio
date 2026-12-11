<?php

namespace App\Models\Concerns;

use App\Support\AutoTranslate;
use Illuminate\Database\Eloquent\Model;

/**
 * Per-language copies of the fields in the model's TRANSLATABLE constant, stored in a
 * `translations` JSON column as {locale: {field: value}}. Base columns hold the text as written,
 * in any supported language. Translations are machine-made: changing a base field drops its old
 * translations, and with DeepL configured every missing translation is filled after the save.
 */
trait HasTranslations
{
    protected static function bootHasTranslations(): void
    {
        // Booted after HasRichText, so a field counts as changed only after its HTML is sanitised.
        static::saving(function (Model $model) {
            $changed = array_keys(array_intersect_key($model->getDirty(), array_flip($model::TRANSLATABLE)));
            if ($changed && $model->translations) {
                $model->translations = AutoTranslate::forget($model->translations, $changed) ?: null;
            }
        });

        static::saved(function (Model $model) {
            if (! AutoTranslate::enabled()) {
                return;
            }
            $fields = AutoTranslate::pending($model->only($model::TRANSLATABLE), $model->translations ?? []);
            if ($fields) {
                AutoTranslate::later(fn () => AutoTranslate::model($model, $fields));
            }
        });
    }

    public function initializeHasTranslations(): void
    {
        $this->mergeCasts(['translations' => 'array']);
    }

    /** The field in $locale, falling back to the text as written. */
    public function translate(string $field, string $locale): mixed
    {
        $value = $this->translations[$locale][$field] ?? null;

        return filled($value) ? $value : $this->{$field};
    }
}
