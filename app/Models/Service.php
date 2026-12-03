<?php

namespace App\Models;

use App\Models\Concerns\FlushesPortfolioCache;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use FlushesPortfolioCache, HasTranslations, LogsActivity;

    public const TRANSLATABLE = ['title', 'short_description', 'description'];

    protected $fillable = ['title', 'icon', 'short_description', 'description', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }
}
