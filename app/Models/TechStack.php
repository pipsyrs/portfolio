<?php

namespace App\Models;

use App\Enums\TechType;
use App\Models\Concerns\FlushesPortfolioCache;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\OwnsUploads;
use Illuminate\Database\Eloquent\Model;

class TechStack extends Model
{
    use FlushesPortfolioCache, LogsActivity, OwnsUploads;

    protected $fillable = ['name', 'type', 'color', 'logo_path'];

    protected function casts(): array
    {
        return ['type' => TechType::class];
    }

    /** @return array<int, string|null> */
    public function uploadPaths(): array
    {
        return [$this->logo_path];
    }
}
