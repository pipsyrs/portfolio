<?php

namespace App\Models;

use App\Enums\TechType;
use App\Models\Concerns\FlushesPortfolioCache;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class TechStack extends Model
{
    use FlushesPortfolioCache, LogsActivity;

    protected $fillable = ['name', 'type', 'color', 'logo_path'];

    protected function casts(): array
    {
        return ['type' => TechType::class];
    }
}
