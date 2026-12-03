@extends('landing.layout')

@php
    $site = $content['site'];
    $profile = $content['profile'] ?? [];
    $name = $profile['fullName'] ?? $site['name'];
    $locale = app()->getLocale();
    $email = ($profile['email'] ?? null) ?: ($site['contactEmail'] ?: null);
    $headline = ($profile['headline'] ?? null) ?: ($site['tagline'] ?: $name);
    $stats = array_filter([
        'years' => ($profile['yearsExperience'] ?? 0) > 0 ? $profile['yearsExperience'].'+' : null,
        'projects' => $profile['stats']['projects'] ?? null,
        'clients' => $profile['stats']['clients'] ?? null,
        'uptime' => $profile['stats']['uptime'] ?? null,
    ]);
    $categories = collect($content['projects'])->pluck('category')->filter()->unique('value')->values();
    $techGroups = collect($content['techStacks'])->groupBy(fn ($t) => __($t['type']['label'] ?? 'Other'));
    $terminal = array_filter([
        'role' => ($profile['headline'] ?? null) ?: $site['name'],
        'experience' => ($profile['yearsExperience'] ?? 0) > 0 ? $profile['yearsExperience'].'+ yrs' : null,
        'stack' => array_slice(array_column($content['techStacks'], 'name'), 0, 4) ?: null,
        'status' => ! empty($profile['availability']) ? 'open_to_work' : 'building',
    ]);
    $aboutText = trim((string) (($profile['about'] ?? null) ?: ($profile['bio'] ?? '')));
    $currentRole = collect($content['careers'])->firstWhere('isCurrent', true);
    $aboutFacts = array_values(array_filter([
        ! empty($profile['location']) ? ['icon' => 'map-pin', 'label' => __('landing.about.location'), 'value' => $profile['location']] : null,
        ($profile['yearsExperience'] ?? 0) > 0 ? ['icon' => 'trending-up', 'label' => __('landing.about.experience'), 'value' => __('landing.about.years', ['count' => $profile['yearsExperience']])] : null,
        $currentRole ? ['icon' => 'briefcase', 'label' => __('landing.about.current'), 'value' => __('landing.about.role_at', ['role' => $currentRole['position'], 'company' => $currentRole['company']])] : null,
        ! empty($profile['availability']) ? ['icon' => 'calendar', 'label' => __('landing.about.availability'), 'value' => $profile['availability']] : null,
    ]));
    $date = fn (?string $value) => $value ? \Illuminate\Support\Carbon::parse($value)->locale($locale)->translatedFormat('M Y') : null;

    $schema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => $name,
        'jobTitle' => $profile['headline'] ?? null,
        'description' => $profile['bio'] ?? null,
        'image' => $profile['avatarUrl'] ?? null,
        'url' => $alternates[$locale],
        'email' => $email ? 'mailto:'.$email : null,
        'address' => ! empty($profile['location']) ? ['@type' => 'PostalAddress', 'addressLocality' => $profile['location']] : null,
        'sameAs' => array_values(array_filter($profile['socials'] ?? [])) ?: null,
        'knowsAbout' => array_column($content['techStacks'], 'name') ?: null,
    ]);
@endphp

@push('head')
    <script type="application/ld+json" data-head>{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('main')
    {{-- ───────── Hero ───────── --}}
    <section class="relative pt-32 pb-16 md:pt-40 md:pb-24" aria-labelledby="hero-title">
        <div class="container-x grid items-center gap-14 lg:grid-cols-[1.15fr_.85fr]">
            <div>
                @if (! empty($profile['availability']) || $email)
                    <p class="reveal inline-flex items-center gap-2.5 rounded-full border border-line bg-tint/[.03] py-1.5 pl-3 pr-4 text-[13px] text-fg-2">
                        <span class="pulse-dot" aria-hidden="true"></span>
                        {{ ($profile['availability'] ?? null) ?: __('landing.hero.available') }}
                    </p>
                @endif

                <p class="reveal mt-8 font-mono text-sm text-accent" style="--delay: 60ms">{{ __('landing.hero.greeting', ['name' => $name]) }}</p>
                <h1 id="hero-title" class="reveal mt-3 text-[clamp(2.5rem,1.6rem+4.2vw,4.5rem)] font-semibold leading-[1.02] tracking-[-0.04em] text-balance" style="--delay: 120ms">
                    <span class="text-gradient">{{ $headline }}</span>
                </h1>
                @if (! empty($profile['bio']))
                    <p class="reveal mt-6 max-w-xl text-lg leading-relaxed text-fg-2 text-pretty" style="--delay: 180ms">{{ $profile['bio'] }}</p>
                @endif

                <div class="reveal mt-9 flex flex-wrap items-center gap-3" style="--delay: 240ms">
                    @if ($content['projects'])
                        <a href="#work" class="btn btn-primary">{{ __('landing.hero.cta_work') }}<x-icon name="arrow-right" :size="18" /></a>
                    @endif
                    <a href="#contact" class="btn btn-ghost">{{ __('landing.hero.cta_contact') }}</a>
                    @if (! empty($profile['resumeUrl']))
                        <a href="{{ $profile['resumeUrl'] }}" target="_blank" rel="noopener" class="btn btn-ghost" data-view-file data-title="{{ __('landing.resume_title', ['name' => $name]) }}"><x-icon name="file-text" :size="18" />{{ __('landing.hero.cta_resume') }}</a>
                    @endif
                </div>

                <div class="reveal mt-8" style="--delay: 300ms">@include('landing.partials.socials')</div>
            </div>

            {{-- Profile card styled as a terminal. --}}
            <div class="reveal relative" style="--delay: 200ms">
                <div class="hero-glow absolute -inset-6 -z-10 rounded-[2rem] bg-[radial-gradient(closest-side,var(--glow),transparent)] opacity-70 blur-2xl" aria-hidden="true"></div>
                <div class="float">
                <div class="card overflow-hidden shadow-[var(--hero-shadow)]" data-tilt>
                    <div class="flex items-center gap-2 border-b border-line px-4 py-3" aria-hidden="true">
                        <span class="size-3 rounded-full bg-[#ff5f57]/80"></span><span class="size-3 rounded-full bg-[#febc2e]/80"></span><span class="size-3 rounded-full bg-[#28c840]/80"></span>
                        <span class="ml-3 font-mono text-xs text-fg-3">~/{{ Str::slug(Str::before($name, ' ')) ?: 'me' }} — whoami</span>
                    </div>
                    <div class="p-6">
                        <div class="flex items-center gap-4">
                            @if (! empty($profile['avatarUrl']))
                                <img src="{{ $profile['avatarUrl'] }}" alt="{{ __('landing.portrait', ['name' => $name]) }}" width="72" height="72" fetchpriority="high"
                                    class="size-18 rounded-2xl border border-line-strong object-cover">
                            @else
                                <span class="grid size-18 place-items-center rounded-2xl border border-line-strong bg-tint/5 text-2xl font-semibold text-accent" aria-hidden="true">{{ Str::upper(Str::substr($name, 0, 1)) }}</span>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate text-lg font-semibold tracking-tight">{{ $name }}</p>
                                @if (! empty($profile['location']))
                                    <p class="mt-0.5 flex items-center gap-1.5 text-sm text-fg-2"><x-icon name="map-pin" :size="15" />{{ $profile['location'] }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="terminal mt-6 overflow-x-auto text-fg-2" aria-hidden="true">
                            <p><span class="c">$</span> cat profile.json</p>
                            <p>{</p>
                            @foreach ($terminal as $key => $value)
                                <p class="pl-4"><span class="k">"{{ $key }}"</span>: @if (is_array($value))[@foreach ($value as $item)<span class="s">"{{ $item }}"</span>{{ $loop->last ? '' : ', ' }}@endforeach]@else<span class="s">"{{ $value }}"</span>@endif{{ $loop->last ? '' : ',' }}</p>
                            @endforeach
                            <p>}</p>
                            <p><span class="c">$</span> <span class="caret"></span></p>
                        </div>
                    </div>
                </div>
                </div>
            </div>
        </div>

        @if ($stats)
            <div class="container-x mt-16 md:mt-20">
                <dl class="reveal grid grid-cols-2 overflow-hidden rounded-2xl border border-line bg-line {{ [1 => 'md:grid-cols-1', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3', 4 => 'md:grid-cols-4'][count($stats)] }}" style="gap: 1px">
                    @foreach ($stats as $key => $value)
                        <div class="bg-canvas/90 px-6 py-6">
                            <dt class="text-sm text-fg-2">{{ __('landing.hero.'.$key) }}</dt>
                            <dd class="mt-1 text-3xl font-semibold tracking-tight tabular-nums md:text-4xl" data-count>{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        @endif
    </section>

    {{-- ───────── Tech marquee ───────── --}}
    @if (count($content['techStacks']) >= 4)
        <div class="marquee overflow-hidden border-y border-line py-5" aria-hidden="true">
            <div class="marquee-track">
                @foreach ([0, 1] as $copy)
                    @foreach ($content['techStacks'] as $tech)
                        @include('landing.partials.tech-chip', ['tech' => $tech])
                    @endforeach
                @endforeach
            </div>
        </div>
    @endif

    {{-- ───────── About ───────── --}}
    @if ($aboutText !== '')
        <section id="about" class="section" aria-labelledby="about-title">
            <div class="container-x grid items-center gap-14 lg:grid-cols-[.8fr_1.2fr] lg:gap-20">
                {{-- Portrait card: floats gently; a slow conic ring turns behind it. --}}
                <div class="reveal relative mx-auto w-full max-w-sm lg:mx-0">
                    <div class="about-ring" aria-hidden="true"></div>
                    <div class="float">
                        <div class="card overflow-hidden p-2 shadow-[var(--hero-shadow)]" data-tilt>
                            @if (! empty($profile['avatarUrl']))
                                <img src="{{ $profile['avatarUrl'] }}" alt="{{ __('landing.portrait', ['name' => $name]) }}" width="640" height="800" loading="lazy" decoding="async"
                                    class="aspect-[4/5] w-full rounded-[1rem] object-cover">
                            @else
                                <div class="grid aspect-[4/5] w-full place-items-center rounded-[1rem] bg-[radial-gradient(circle_at_30%_20%,var(--glow),transparent_65%)]" aria-hidden="true">
                                    <span class="text-gradient text-8xl font-semibold tracking-[-0.05em]">{{ Str::upper(Str::substr($name, 0, 1)) }}</span>
                                </div>
                            @endif
                            <div class="flex items-center justify-between gap-3 px-3 pb-2 pt-4">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold tracking-tight">{{ $name }}</p>
                                    @if (! empty($profile['headline']))
                                        <p class="truncate text-sm text-fg-2">{{ $profile['headline'] }}</p>
                                    @endif
                                </div>
                                @if (! empty($profile['availability']))
                                    <span class="pulse-dot shrink-0" title="{{ $profile['availability'] }}" aria-hidden="true"></span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="reveal">
                        <p class="eyebrow">{{ __('landing.about.eyebrow') }}</p>
                        <h2 id="about-title" class="h-section mt-4">{{ __('landing.about.title') }}</h2>
                    </div>
                    <div class="reveal mt-6 space-y-4 text-lg leading-relaxed text-fg-2 text-pretty" style="--delay: 80ms">
                        @foreach (preg_split('/\R\s*\R/', $aboutText) as $paragraph)
                            <p class="whitespace-pre-line">{{ trim($paragraph) }}</p>
                        @endforeach
                    </div>

                    @if ($aboutFacts)
                        <dl class="reveal mt-10 grid gap-3 sm:grid-cols-2" style="--delay: 140ms" aria-label="{{ __('landing.about.facts') }}">
                            @foreach ($aboutFacts as $fact)
                                <div class="card card-hover flex items-start gap-3 p-4">
                                    <span class="card-icon grid size-10 shrink-0 place-items-center rounded-xl border border-line-strong bg-tint/[.04] text-accent"><x-icon :name="$fact['icon']" :size="18" /></span>
                                    <div class="min-w-0">
                                        <dt class="font-mono text-xs uppercase tracking-[.12em] text-fg-3">{{ $fact['label'] }}</dt>
                                        <dd class="mt-1 font-medium">{{ $fact['value'] }}</dd>
                                    </div>
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    <div class="reveal mt-10 flex flex-wrap items-center gap-3" style="--delay: 200ms">
                        <a href="#contact" class="btn btn-primary">{{ __('landing.about.cta_contact') }}<x-icon name="arrow-right" :size="18" /></a>
                        @if (! empty($profile['resumeUrl']))
                            <a href="{{ $profile['resumeUrl'] }}" target="_blank" rel="noopener" class="btn btn-ghost" data-view-file data-title="{{ __('landing.resume_title', ['name' => $name]) }}"><x-icon name="file-text" :size="18" />{{ __('landing.hero.cta_resume') }}</a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ───────── Services ───────── --}}
    @if ($content['services'] || $content['specialists'])
        <section id="services" class="section" aria-labelledby="services-title">
            <div class="container-x">
                <div class="reveal max-w-2xl">
                    <p class="eyebrow">{{ __('landing.services.eyebrow') }}</p>
                    <h2 id="services-title" class="h-section mt-4">{{ __('landing.services.title') }}</h2>
                    <p class="mt-4 text-lg text-fg-2">{{ __('landing.services.intro') }}</p>
                </div>

                @if ($content['services'])
                    <div class="mt-12 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($content['services'] as $service)
                            <article class="reveal card card-hover p-7" style="--delay: {{ ($loop->index % 3) * 80 }}ms">
                                <span class="card-icon grid size-12 place-items-center rounded-xl border border-line-strong bg-tint/[.04] text-accent"><x-icon :name="$service['icon']" :size="22" /></span>
                                <h3 class="mt-6 text-lg font-semibold tracking-tight">{{ $service['title'] }}</h3>
                                <p class="mt-2 leading-relaxed text-fg-2">{{ $service['shortDescription'] }}</p>
                                @php
                                    // The detailed text often repeats the short one; show only what it adds.
                                    $details = trim((string) $service['description']);
                                    if (str_starts_with($details, (string) $service['shortDescription'])) {
                                        $details = trim(Str::after($details, $service['shortDescription']));
                                    }
                                @endphp
                                @if ($details !== '')
                                    <p class="mt-5 border-t border-line pt-4 font-mono text-xs leading-relaxed text-fg-3 whitespace-pre-line">{{ $details }}</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif

                @if ($content['specialists'])
                    <div class="reveal mt-14">
                        <h3 class="font-mono text-xs uppercase tracking-[.14em] text-fg-3">{{ __('landing.specialists.title') }}</h3>
                        <ul class="mt-5 grid gap-3 sm:grid-cols-[repeat(auto-fill,minmax(16rem,1fr))]">
                            @foreach ($content['specialists'] as $specialist)
                                <li class="flex gap-3 rounded-2xl border border-line p-4">
                                    <x-icon :name="$specialist['icon']" :size="20" class="mt-0.5 text-accent" />
                                    <div>
                                        <p class="font-medium">{{ $specialist['name'] }}</p>
                                        @if ($specialist['description'])
                                            <p class="mt-1 text-sm leading-relaxed text-fg-2">{{ $specialist['description'] }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ───────── Work ───────── --}}
    <section id="work" class="section border-t border-line" aria-labelledby="work-title">
        <div class="container-x">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="reveal max-w-2xl">
                    <p class="eyebrow">{{ __('landing.work.eyebrow') }}</p>
                    <h2 id="work-title" class="h-section mt-4">{{ __('landing.work.title') }}</h2>
                    <p class="mt-4 text-lg text-fg-2">{{ __('landing.work.intro') }}</p>
                </div>
                @if ($categories->count() > 1)
                    <div class="no-js-hidden reveal flex-wrap gap-2" role="group" aria-label="{{ __('landing.work.filter') }}">
                        <button type="button" class="filter-btn" data-filter="all" aria-pressed="true">{{ __('landing.work.all') }}</button>
                        @foreach ($categories as $category)
                            <button type="button" class="filter-btn" data-filter="{{ $category['value'] }}" aria-pressed="false">{{ $category['label'] }}</button>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($content['projects'])
                <div class="mt-12 grid gap-5 md:grid-cols-2">
                    @foreach ($content['projects'] as $project)
                        @php $url = \App\Support\Locales::url($locale, 'projects/'.$project['slug']); @endphp
                        <article data-category="{{ $project['category']['value'] ?? '' }}"
                            class="reveal card card-hover group flex flex-col overflow-hidden {{ $loop->first && $project['isFeatured'] ? 'md:col-span-2 md:grid md:grid-cols-[1.25fr_1fr]' : '' }}"
                            style="--delay: {{ ($loop->index % 2) * 90 }}ms">
                            <div class="relative aspect-[16/10] overflow-hidden border-b border-line bg-canvas-2 {{ $loop->first && $project['isFeatured'] ? 'md:aspect-auto md:h-full md:border-b-0 md:border-r' : '' }}">
                                @if ($project['thumbnailUrl'])
                                    <img src="{{ $project['thumbnailUrl'] }}" alt="{{ __('landing.thumbnail', ['title' => $project['title']]) }}" width="1280" height="800"
                                        loading="lazy" decoding="async" class="size-full object-cover transition-transform duration-700 group-hover:scale-[1.04]">
                                @else
                                    <div class="grid size-full place-items-center bg-[radial-gradient(circle_at_30%_20%,var(--glow),transparent_60%)]" aria-hidden="true">
                                        <span class="font-mono text-5xl font-semibold text-fg/15">{{ Str::upper(Str::substr($project['title'], 0, 2)) }}</span>
                                    </div>
                                @endif
                                @if ($project['isFeatured'])
                                    <span class="chip absolute left-4 top-4 border-line-strong bg-canvas/70 text-fg backdrop-blur"><x-icon name="star" :size="12" class="text-accent" />{{ __('landing.work.featured') }}</span>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col p-6 md:p-7">
                                <p class="flex items-center gap-2 font-mono text-xs text-fg-3">
                                    @if ($project['category'])<span class="text-accent">{{ $project['category']['label'] }}</span>@endif
                                    @if ($project['year'])<span aria-hidden="true">·</span><span>{{ $project['year'] }}</span>@endif
                                </p>
                                <h3 class="mt-3 text-xl font-semibold tracking-tight">
                                    <a href="{{ $url }}" class="after:absolute after:inset-0 after:content-['']">{{ $project['title'] }}</a>
                                </h3>
                                @if ($project['summary'])
                                    <p class="mt-2 leading-relaxed text-fg-2">{{ $project['summary'] }}</p>
                                @endif
                                @if ($project['techStack'])
                                    <div class="mt-5 flex flex-wrap gap-1.5">
                                        @foreach (array_slice($project['techStack'], 0, 5) as $tech)
                                            @include('landing.partials.tech-chip', ['tech' => $tech])
                                        @endforeach
                                    </div>
                                @endif
                                <p class="mt-auto flex items-center gap-1.5 pt-6 text-sm font-medium text-accent" aria-hidden="true">
                                    {{ __('landing.work.view') }}<x-icon name="arrow-up-right" :size="16" class="transition-transform group-hover:-translate-y-0.5 group-hover:translate-x-0.5" />
                                </p>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="mt-12 rounded-2xl border border-dashed border-line p-10 text-center text-fg-2">{{ __('landing.work.empty') }}</p>
            @endif
        </div>
    </section>

    {{-- ───────── Experience ───────── --}}
    @if ($content['careers'])
        <section id="experience" class="section border-t border-line" aria-labelledby="experience-title">
            <div class="container-x grid gap-12 lg:grid-cols-[.8fr_1.2fr]">
                <div class="reveal lg:sticky lg:top-28 lg:self-start">
                    <p class="eyebrow">{{ __('landing.experience.eyebrow') }}</p>
                    <h2 id="experience-title" class="h-section mt-4">{{ __('landing.experience.title') }}</h2>
                    @if (! empty($profile['resumeUrl']))
                        <a href="{{ $profile['resumeUrl'] }}" target="_blank" rel="noopener" class="btn btn-ghost mt-8" data-view-file data-title="{{ __('landing.resume_title', ['name' => $name]) }}"><x-icon name="file-text" :size="18" />{{ __('landing.hero.cta_resume') }}</a>
                    @endif
                </div>
                <ol class="timeline space-y-10">
                    @foreach ($content['careers'] as $career)
                        <li class="reveal relative pl-10">
                            <span class="absolute left-0 top-1.5 grid size-[15px] place-items-center rounded-full border border-line-strong bg-canvas" aria-hidden="true">
                                <span class="size-[7px] rounded-full {{ $career['isCurrent'] ? 'pulse-dot bg-ok' : 'bg-fg-3' }}"></span>
                            </span>
                            <p class="flex flex-wrap items-center gap-x-2 gap-y-1 font-mono text-xs text-fg-3">
                                <time datetime="{{ $career['startDate'] }}">{{ $career['period'] }}</time>
                                @if ($career['isCurrent'])<span class="rounded-full bg-ok/10 px-2 py-0.5 text-ok">{{ __('landing.experience.now') }}</span>@endif
                            </p>
                            <h3 class="mt-2 text-xl font-semibold tracking-tight">{{ $career['position'] }}</h3>
                            <p class="mt-1 text-fg-2">
                                <span class="font-medium text-fg">{{ $career['company'] }}</span>
                                @if ($career['employmentType'])<span aria-hidden="true"> · </span>{{ $career['employmentType']['label'] }}@endif
                                @if ($career['location'])<span aria-hidden="true"> · </span>{{ $career['location'] }}@endif
                            </p>
                            @if ($career['highlights'])
                                <ul class="mt-4 space-y-2 text-fg-2">
                                    @foreach ($career['highlights'] as $line)
                                        <li class="flex gap-3 leading-relaxed"><span class="mt-[.7em] h-px w-3 shrink-0 bg-accent" aria-hidden="true"></span>{{ $line }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($career['techStack'])
                                <div class="mt-4 flex flex-wrap gap-1.5">
                                    @foreach ($career['techStack'] as $tech)
                                        @include('landing.partials.tech-chip', ['tech' => $tech])
                                    @endforeach
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    {{-- ───────── Certifications ───────── --}}
    @if ($content['certifications'])
        <section id="certifications" class="section border-t border-line" aria-labelledby="certifications-title">
            <div class="container-x">
                <div class="reveal max-w-2xl">
                    <p class="eyebrow">{{ __('landing.certifications.eyebrow') }}</p>
                    <h2 id="certifications-title" class="h-section mt-4">{{ __('landing.certifications.title') }}</h2>
                </div>
                <div class="mt-12 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($content['certifications'] as $cert)
                        <article class="reveal card card-hover flex flex-col p-6" style="--delay: {{ ($loop->index % 3) * 80 }}ms">
                            <div class="flex items-start justify-between gap-3">
                                <span class="card-icon grid size-11 shrink-0 place-items-center rounded-xl border border-line-strong bg-tint/[.04] text-accent"><x-icon name="award" :size="20" /></span>
                                @if ($cert['isExpired'])
                                    <span class="chip">{{ __('landing.certifications.expired') }}</span>
                                @endif
                            </div>
                            <h3 class="mt-5 font-semibold leading-snug tracking-tight">{{ $cert['name'] }}</h3>
                            <p class="mt-1 text-sm text-fg-2">{{ $cert['issuer'] }}</p>
                            @if ($cert['description'])
                                <p class="mt-3 text-sm leading-relaxed text-fg-3">{{ $cert['description'] }}</p>
                            @endif
                            @if ($cert['skills'])
                                <div class="mt-4 flex flex-wrap gap-1.5">
                                    @foreach ($cert['skills'] as $skill)<span class="chip">{{ $skill }}</span>@endforeach
                                </div>
                            @endif
                            <div class="mt-auto flex items-center justify-between gap-3 pt-5 text-sm">
                                <span class="font-mono text-xs text-fg-3">{{ __('landing.certifications.issued', ['date' => $date($cert['issueDate'])]) }}</span>
                                <span class="flex flex-wrap items-center justify-end gap-x-4 gap-y-1">
                                    @if ($cert['fileUrl'])
                                        <a href="{{ $cert['fileUrl'] }}" target="_blank" rel="noopener" data-view-file data-title="{{ $cert['name'] }}" class="inline-flex items-center gap-1 font-medium text-accent hover:underline">
                                            {{ __('landing.certifications.view') }}<x-icon name="eye" :size="14" />
                                        </a>
                                    @endif
                                    @if ($cert['credentialUrl'])
                                        <a href="{{ $cert['credentialUrl'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-medium text-accent hover:underline">
                                            {{ __('landing.certifications.verify') }}<x-icon name="arrow-up-right" :size="14" />
                                        </a>
                                    @endif
                                </span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ───────── Stack ───────── --}}
    @if ($content['techStacks'] || $content['infraTools'])
        <section id="stack" class="section border-t border-line" aria-labelledby="stack-title">
            <div class="container-x">
                <div class="reveal max-w-2xl">
                    <p class="eyebrow">{{ __('landing.stack.eyebrow') }}</p>
                    <h2 id="stack-title" class="h-section mt-4">{{ __('landing.stack.title') }}</h2>
                </div>
                <div class="mt-12 grid gap-4 md:grid-cols-2">
                    @foreach ($techGroups as $label => $items)
                        <div class="reveal card p-6">
                            <h3 class="font-mono text-xs uppercase tracking-[.14em] text-fg-3">{{ $label }}</h3>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($items as $tech)@include('landing.partials.tech-chip', ['tech' => $tech])@endforeach
                            </div>
                        </div>
                    @endforeach
                    @if ($content['infraTools'])
                        <div class="reveal card p-6 {{ $techGroups->count() % 2 === 0 ? 'md:col-span-2' : '' }}">
                            <h3 class="font-mono text-xs uppercase tracking-[.14em] text-fg-3">{{ __('landing.stack.infra') }}</h3>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($content['infraTools'] as $tool)@include('landing.partials.tech-chip', ['tech' => $tool])@endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ───────── Contact ───────── --}}
    <section id="contact" class="section" aria-labelledby="contact-title">
        <div class="container-x">
            <div class="reveal card relative overflow-hidden px-6 py-14 md:px-16 md:py-20">
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(40rem_20rem_at_50%_0%,var(--glow),transparent_70%)]" aria-hidden="true"></div>
                <div class="relative grid gap-12 lg:grid-cols-[.9fr_1.1fr] lg:gap-16">
                    <div>
                        <p class="eyebrow">{{ __('landing.contact.eyebrow') }}</p>
                        <h2 id="contact-title" class="mt-5 max-w-2xl text-[clamp(2rem,1.4rem+2.6vw,3.25rem)] font-semibold leading-[1.08] tracking-[-0.03em] text-balance">{{ __('landing.contact.title') }}</h2>
                        <p class="mt-5 max-w-lg text-lg text-fg-2">{{ __('landing.contact.text') }}</p>
                        @if (! empty($profile['phone']))
                            <p class="mt-8 font-mono text-sm text-fg-3"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $profile['phone']) }}" class="hover:text-fg">{{ $profile['phone'] }}</a></p>
                        @endif
                        <div class="mt-8">@include('landing.partials.socials')</div>
                    </div>

                    @include('landing.partials.contact-form')
                </div>
            </div>
        </div>
    </section>
@endsection
