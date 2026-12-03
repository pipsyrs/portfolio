<?php

namespace App\Models;

use App\Enums\InfraCategory;
use App\Models\Concerns\FlushesPortfolioCache;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class InfraTool extends Model
{
    use FlushesPortfolioCache, LogsActivity;

    protected $fillable = ['name', 'category', 'logo_path'];

    protected function casts(): array
    {
        return ['category' => InfraCategory::class];
    }
}
