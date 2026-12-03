<?php

namespace App\Support;

use App\Models\Career;
use App\Models\Certification;
use App\Models\InfraTool;
use App\Models\Profile;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Specialist;
use App\Models\TechStack;
use Illuminate\Support\Facades\Cache;

/**
 * Public content rendered by the landing page, per language. Only published/active
 * content and display fields are included; cached until any content model changes.
 */
final class PortfolioContent
{
    private const CACHE_KEY = 'portfolio.content';

    private const CACHE_TTL = 3600;

    public static function flush(): void
    {
        foreach (array_keys(Locales::SUPPORTED) as $locale) {
            Cache::forget(self::cacheKey($locale));
        }
    }

    public static function portfolio(?string $locale = null): array
    {
        return self::payload(self::locale($locale))['portfolio'];
    }

    public static function project(string $slug, ?string $locale = null): ?array
    {
        return self::payload(self::locale($locale))['projects'][$slug] ?? null;
    }

    private static function locale(?string $locale): string
    {
        return Locales::isSupported($locale) ? $locale : Locales::default();
    }

    /** Tied to this file's version, so a deploy that changes the payload never serves the old shape. */
    private static function cacheKey(string $locale): string
    {
        return self::CACHE_KEY.'.'.$locale.'.'.filemtime(__FILE__);
    }

    /** @return array{portfolio: array, projects: array<string, array>} */
    private static function payload(string $locale): array
    {
        return Cache::remember(self::cacheKey($locale), self::CACHE_TTL, function () use ($locale) {
            $projects = Project::query()
                ->where('status', 'published')
                ->with(['techStacks', 'infraTools', 'images' => fn ($q) => $q->orderBy('sort_order')])
                ->orderByDesc('is_featured')->orderByDesc('year')->orderByDesc('published_at')
                ->get();

            return [
                'portfolio' => [
                    'locale' => $locale,
                    'site' => self::site($locale),
                    'profile' => self::profile($locale),
                    'services' => Service::query()->where('is_active', true)->orderBy('sort_order')->get()
                        ->map(fn (Service $s) => [
                            'title' => $s->translate('title', $locale),
                            'icon' => $s->icon,
                            'shortDescription' => $s->translate('short_description', $locale),
                            'description' => $s->translate('description', $locale),
                        ])->all(),
                    'projects' => $projects->map(fn (Project $p) => self::projectSummary($p, $locale))->all(),
                    'careers' => Career::query()->with('techStacks')->orderByDesc('is_current')->orderByDesc('start_date')->get()
                        ->map(fn (Career $c) => [
                            'company' => $c->company,
                            'position' => $c->translate('position', $locale),
                            'employmentType' => self::option($c->employment_type, $locale),
                            'location' => $c->location,
                            'startDate' => $c->start_date?->toDateString(),
                            'endDate' => $c->end_date?->toDateString(),
                            'isCurrent' => $c->is_current,
                            'period' => $c->period($locale),
                            'description' => $c->translate('description', $locale),
                            'highlights' => self::lines($c->translate('description', $locale)),
                            'techStack' => $c->techStacks->map(self::tech(...))->all(),
                        ])->all(),
                    'certifications' => Certification::query()->orderByDesc('issue_date')->get()
                        ->map(fn (Certification $c) => [
                            'name' => $c->name,
                            'issuer' => $c->issuer,
                            'description' => $c->translate('description', $locale),
                            'skills' => $c->skills ?? [],
                            'issueDate' => $c->issue_date?->toDateString(),
                            'expiryDate' => $c->expiry_date?->toDateString(),
                            'isExpired' => $c->isExpired(),
                            'credentialId' => $c->credential_id,
                            'credentialUrl' => $c->credential_url,
                            'fileUrl' => Uploads::url($c->file_path),
                        ])->all(),
                    'techStacks' => TechStack::query()->orderBy('name')->get()->map(self::tech(...))->all(),
                    'infraTools' => InfraTool::query()->orderBy('name')->get()
                        ->map(fn (InfraTool $t) => [
                            'name' => $t->name,
                            'category' => self::option($t->category, $locale),
                            'logoUrl' => Uploads::url($t->logo_path),
                        ])->all(),
                    'specialists' => Specialist::query()->orderBy('name')->get()
                        ->map(fn (Specialist $s) => [
                            'name' => $s->translate('name', $locale),
                            'description' => $s->translate('description', $locale),
                            'icon' => $s->icon,
                        ])->all(),
                    'updatedAt' => now()->toIso8601String(),
                ],
                'projects' => $projects->mapWithKeys(fn (Project $p) => [$p->slug => self::projectDetail($p, $locale)])->all(),
            ];
        });
    }

    private static function site(string $locale): array
    {
        $s = Setting::allValues();

        return [
            'name' => $s['site_name'],
            'tagline' => Setting::translated('tagline', $locale),
            'defaultLanguage' => Locales::default(),
            'metaTitle' => Setting::translated('meta_title', $locale),
            'metaDescription' => Setting::translated('meta_description', $locale),
            'logoUrl' => Uploads::url($s['logo_path']),
            'faviconUrl' => Uploads::url($s['favicon_path']),
            'ogImageUrl' => Uploads::url($s['og_image_path']),
            'accentColor' => $s['accent_color'],
            'contactEmail' => $s['contact_email'],
            'googleAnalyticsId' => $s['ga_id'],
        ];
    }

    private static function profile(string $locale): ?array
    {
        $p = Profile::query()->first();

        return $p ? [
            'fullName' => $p->full_name,
            'headline' => $p->translate('headline', $locale),
            'bio' => $p->translate('bio', $locale),
            'about' => $p->translate('about', $locale),
            'location' => $p->location,
            'yearsExperience' => $p->years_experience,
            'availability' => $p->translate('availability', $locale),
            'stats' => ['projects' => $p->stat_projects, 'clients' => $p->stat_clients, 'uptime' => $p->stat_uptime],
            'avatarUrl' => Uploads::url($p->avatar_path),
            'email' => $p->email,
            'phone' => $p->phone,
            'website' => $p->website,
            'resumeUrl' => Uploads::url($p->resume_path),
            'socials' => [
                'github' => $p->github_url,
                'linkedin' => $p->linkedin_url,
                'instagram' => $p->instagram_url,
                'x' => $p->x_url,
            ],
        ] : null;
    }

    private static function projectSummary(Project $p, string $locale): array
    {
        return [
            'slug' => $p->slug,
            'title' => $p->translate('title', $locale),
            'summary' => $p->translate('summary', $locale),
            'category' => self::option($p->category, $locale),
            'client' => $p->client,
            'role' => $p->translate('role', $locale),
            'year' => $p->year,
            'isFeatured' => $p->is_featured,
            'thumbnailUrl' => Uploads::url($p->thumbnail_path),
            'gallery' => $p->images->map(fn (ProjectImage $i) => Uploads::url($i->path))->all(),
            'liveUrl' => $p->live_url,
            'repositoryUrl' => $p->repository_url,
            'techStack' => $p->techStacks->map(self::tech(...))->all(),
            'tools' => $p->infraTools->pluck('name')->all(),
            'publishedAt' => $p->published_at?->toIso8601String(),
        ];
    }

    private static function projectDetail(Project $p, string $locale): array
    {
        return self::projectSummary($p, $locale) + [
            'description' => $p->translate('description', $locale),
            'descriptionHtml' => $p->descriptionHtml($locale),
        ];
    }

    private static function tech(TechStack $t): array
    {
        return [
            'name' => $t->name,
            'type' => self::option($t->type),
            'color' => $t->color,
            'logoUrl' => Uploads::url($t->logo_path),
        ];
    }

    /** @return array{value: string, label: string}|null */
    private static function option(?\BackedEnum $enum, string $locale = 'en'): ?array
    {
        return $enum ? ['value' => $enum->value, 'label' => __($enum->label(), [], $locale)] : null;
    }

    /** @return list<string> */
    private static function lines(?string $text): array
    {
        return collect(preg_split('/\R/', (string) $text))
            ->map(fn ($line) => trim(ltrim(trim($line), '-*• ')))
            ->filter()->values()->all();
    }
}
