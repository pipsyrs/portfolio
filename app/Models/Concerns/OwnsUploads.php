<?php

namespace App\Models\Concerns;

use App\Support\Uploads;
use Illuminate\Database\Eloquent\Model;

/** Uploaded files that belong to the record are removed once the record is deleted. */
trait OwnsUploads
{
    /** @return array<int, string|null> */
    abstract public function uploadPaths(): array;

    protected static function bootOwnsUploads(): void
    {
        // Paths are read before the delete: cascaded child rows (e.g. gallery images) are gone after it.
        $pending = new \WeakMap;
        static::deleting(function (Model $model) use ($pending) {
            $pending[$model] = $model->uploadPaths();
        });
        static::deleted(function (Model $model) use ($pending) {
            array_map(Uploads::delete(...), $pending[$model] ?? []);
            unset($pending[$model]);
        });
    }
}
