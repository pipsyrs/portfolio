<?php

namespace App\Models;

use App\Models\Concerns\FlushesPortfolioCache;
use App\Models\Concerns\HasRichText;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    use FlushesPortfolioCache, HasRichText, HasTranslations, LogsActivity;

    public const TRANSLATABLE = ['headline', 'bio', 'about', 'location', 'availability'];

    /** Editor HTML, sanitised on save (HasRichText). */
    public const RICH_TEXT = ['about'];

    protected $fillable = [
        'full_name', 'headline', 'bio', 'about', 'location', 'years_experience', 'availability',
        'stat_projects', 'stat_clients', 'stat_uptime', 'avatar_path',
        'email', 'phone', 'website', 'github_url', 'linkedin_url', 'instagram_url', 'x_url', 'resume_path',
    ];

    protected function casts(): array
    {
        return ['years_experience' => 'integer'];
    }

    public static function current(): self
    {
        return static::query()->first()
            ?? new static(array_fill_keys((new static)->getFillable(), null) + ['full_name' => '', 'years_experience' => 0]);
    }

    public function activityLabel(): string
    {
        return 'Personal profile';
    }

    /** @return list<array{label: string, done: bool}> */
    public function completenessItems(): array
    {
        return [
            ['label' => 'Profile photo', 'done' => filled($this->avatar_path)],
            ['label' => 'Headline', 'done' => filled($this->headline)],
            ['label' => 'Short bio', 'done' => filled($this->bio)],
            ['label' => 'Location', 'done' => filled($this->location)],
            ['label' => 'Contact email & phone', 'done' => filled($this->email) && filled($this->phone)],
            ['label' => 'Social links', 'done' => filled($this->github_url) || filled($this->linkedin_url)],
            ['label' => 'Resume (PDF)', 'done' => filled($this->resume_path)],
        ];
    }

    public function completeness(): int
    {
        $items = $this->completenessItems();

        return (int) round(count(array_filter($items, fn ($i) => $i['done'])) / count($items) * 100);
    }
}
