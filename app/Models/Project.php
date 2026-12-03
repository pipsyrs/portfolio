<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Models\Concerns\FlushesPortfolioCache;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Project extends Model
{
    use FlushesPortfolioCache, HasTranslations, LogsActivity;

    public const TRANSLATABLE = ['title', 'summary', 'description', 'role'];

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

    /**
     * Safe HTML from the stored Markdown: raw HTML is stripped and unsafe links are dropped.
     * Without a locale the base (default-language) description is used.
     */
    public function descriptionHtml(?string $locale = null): string
    {
        $markdown = $locale ? $this->translate('description', $locale) : $this->description;

        return Str::markdown((string) $markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
