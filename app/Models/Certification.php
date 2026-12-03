<?php

namespace App\Models;

use App\Models\Concerns\FlushesPortfolioCache;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Certification extends Model
{
    use FlushesPortfolioCache, HasTranslations, LogsActivity;

    public const TRANSLATABLE = ['description'];

    protected $fillable = ['name', 'issuer', 'description', 'skills', 'issue_date', 'expiry_date', 'credential_id', 'credential_url', 'file_path'];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'expiry_date' => 'date', 'skills' => 'array'];
    }

    public function isExpired(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->isPast();
    }
}
