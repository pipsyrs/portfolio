<?php

namespace App\Models;

use App\Enums\InfraCategory;
use App\Models\Concerns\FlushesPortfolioCache;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\OwnsUploads;
use Illuminate\Database\Eloquent\Model;

class InfraTool extends Model
{
    use FlushesPortfolioCache, LogsActivity, OwnsUploads;

    protected $fillable = ['name', 'category', 'logo_path'];

    protected function casts(): array
    {
        return ['category' => InfraCategory::class];
    }

    /** @return array<int, string|null> */
    public function uploadPaths(): array
    {
        return [$this->logo_path];
    }
}
