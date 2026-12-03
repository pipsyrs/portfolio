<?php

namespace App\Models\Concerns;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Model;

/** Records created/updated/deleted events of the signed-in user to the activity timeline. */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function (Model $model) use ($event) {
                if (! auth()->check()) {
                    return;
                }

                Activity::create([
                    'user_id' => auth()->id(),
                    'event' => $event,
                    'subject_type' => class_basename($model),
                    'subject_label' => mb_strimwidth($model->activityLabel(), 0, 250, '…'),
                ]);
            });
        }
    }

    public function activityLabel(): string
    {
        return (string) ($this->title ?? $this->name ?? '');
    }
}
