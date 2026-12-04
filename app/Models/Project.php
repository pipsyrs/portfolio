<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Models\Concerns\FlushesPortfolioCache;
use App\Models\Concerns\HasRichText;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\OwnsUploads;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use FlushesPortfolioCache, HasRichText, HasTranslations, LogsActivity, OwnsUploads;

    public const TRANSLATABLE = ['title', 'summary', 'description', 'role'];

    /** Editor HTML, sanitised on save (HasRichText). */
    public const RICH_TEXT = ['description'];

    protected $fillable = [
        'title', 'slug', 'summary', 'description', 'status', 'is_featured', 'thumbnail_path',
        'category', 'client', 'role', 'year', 'live_url', 'repository_url', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'category' => ProjectCategory::class,
            'is_featured' => 'boolean',
            'year' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function techStacks(): BelongsToMany
    {
        return $this->belongsToMany(TechStack::class);
    }

    public function infraTools(): BelongsToMany
    {
        return $this->belongsToMany(InfraTool::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProjectImage::class)->orderBy('sort_order');
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        $query->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
            ->where('title', 'like', '%'.addcslashes($term, '%_\\').'%')
            ->orWhere('client', 'like', '%'.addcslashes($term, '%_\\').'%')));
    }

    /** @return array<int, string|null> */
    public function uploadPaths(): array
    {
        return [$this->thumbnail_path, ...$this->images()->pluck('path')->all()];
    }
}
