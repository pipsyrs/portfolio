<?php

namespace App\Models\Concerns;

use App\Support\RichText;
use Illuminate\Database\Eloquent\Model;

/**
 * Fields in the model's RICH_TEXT constant hold editor HTML. It is sanitised on every save,
 * including the per-language copies in `translations`; empty content is stored as null.
 */
trait HasRichText
{
    protected static function bootHasRichText(): void
    {
        static::saving(function (Model $model) {
            foreach ($model::RICH_TEXT as $field) {
                if ($model->isDirty($field)) {
                    $model->{$field} = RichText::sanitize($model->{$field}) ?: null;
                }
            }

            if ($model->isDirty('translations') && is_array($model->translations)) {
                $translations = $model->translations;
                foreach ($translations as $locale => $values) {
                    foreach (array_intersect_key($values, array_flip($model::RICH_TEXT)) as $field => $value) {
                        $clean = RichText::sanitize(is_string($value) ? $value : null);
                        if ($clean === '') {
                            unset($translations[$locale][$field]);
                        } else {
                            $translations[$locale][$field] = $clean;
                        }
                    }
                }
                $model->translations = array_filter($translations) ?: null;
            }
        });
    }

    /** The field in $locale as safe HTML ('' when empty). */
    public function richText(string $field, string $locale): string
    {
        return RichText::sanitize($this->translate($field, $locale));
    }
}
