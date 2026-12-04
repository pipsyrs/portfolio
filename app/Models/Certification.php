<?php

namespace App\Models;

use App\Models\Concerns\FlushesPortfolioCache;
use App\Models\Concerns\HasRichText;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\OwnsUploads;
use Illuminate\Database\Eloquent\Model;

class Certification extends Model
{
    use FlushesPortfolioCache, HasRichText, HasTranslations, LogsActivity, OwnsUploads;

    public const TRANSLATABLE = ['description'];

    /** Editor HTML, sanitised on save (HasRichText). */
    public const RICH_TEXT = ['description'];

    protected $fillable = ['name', 'issuer', 'description', 'skills', 'issue_date', 'expiry_date', 'credential_id', 'credential_url', 'file_path'];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'expiry_date' => 'date', 'skills' => 'array'];
    }

    public function isExpired(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->isPast();
    }

    /** @return array<int, string|null> */
    public function uploadPaths(): array
    {
        return [$this->file_path];
    }
}
