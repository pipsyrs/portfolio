<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Models\Concerns\FlushesPortfolioCache;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Career extends Model
{
    use FlushesPortfolioCache, HasTranslations, LogsActivity;

    public const TRANSLATABLE = ['position', 'description'];

    protected $fillable = [
        'company', 'position', 'employment_type', 'location',
        'start_date', 'end_date', 'is_current', 'description',
    ];

    protected function casts(): array
    {
        return [
            'employment_type' => EmploymentType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function techStacks(): BelongsToMany
    {
        return $this->belongsToMany(TechStack::class);
    }

    public function period(string $locale = 'en'): string
    {
        $month = fn ($date) => $date->locale($locale)->translatedFormat('M Y');
        $end = $this->is_current ? __('Present', [], $locale) : ($this->end_date ? $month($this->end_date) : null);

        return $month($this->start_date).' – '.($end ?? '—');
    }

    public function activityLabel(): string
    {
        return "{$this->position} at {$this->company}";
    }
}
