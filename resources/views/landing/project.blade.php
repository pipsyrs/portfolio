@extends('landing.layout')

@php
    $locale = app()->getLocale();
    $home = \App\Support\Locales::url($locale);
    $pageTitle = $project['title'].' — '.$content['site']['name'];
    $pageDescription = $project['summary'] ?: Str::limit(strip_tags($project['descriptionHtml']), 160);
    $pageImage = $project['thumbnailUrl'];
    $ogType = 'article';
    $meta = array_filter([
        'category' => $project['category']['label'] ?? null,
        'year' => $project['year'],
        'client' => $project['client'],
        'role' => $project['role'],
    ]);
    $author = $content['profile']['fullName'] ?? $content['site']['name'];

    $schema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'CreativeWork',
        'name' => $project['title'],
        'description' => $project['summary'],
        'image' => $project['thumbnailUrl'],
        'url' => $alternates[$locale],
        'inLanguage' => $locale,
        'dateCreated' => $project['year'] ? (string) $project['year'] : null,
        'author' => ['@type' => 'Person', 'name' => $author, 'url' => $home],
        'keywords' => array_column($project['techStack'], 'name') ? implode(', ', array_column($project['techStack'], 'name')) : null,
    ]);
@endphp

@push('head')
    <script type="application/ld+json" data-head>{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('main')
    <article class="pt-32 md:pt-40" aria-labelledby="project-title">
        <header class="container-x">
            <a href="{{ $home }}#work" class="reveal inline-flex items-center gap-2 text-sm text-fg-2 transition-colors hover:text-fg">
                <x-icon name="arrow-left" :size="16" />{{ __('landing.project.back') }}
            </a>
            <div class="mt-8 grid gap-10 lg:grid-cols-[1.3fr_.7fr] lg:items-end">
                <div>
                    @if ($project['category'])
                        <p class="reveal eyebrow">{{ $project['category']['label'] }}</p>
                    @endif
                    <h1 id="project-title" class="reveal mt-4 text-[clamp(2.25rem,1.5rem+3.4vw,4rem)] font-semibold leading-[1.04] tracking-[-0.035em] text-balance" style="--delay: 60ms">{{ $project['title'] }}</h1>
                    @if ($project['summary'])
                        <p class="reveal mt-6 max-w-2xl text-lg leading-relaxed text-fg-2 text-pretty" style="--delay: 120ms">{{ $project['summary'] }}</p>
                    @endif
                </div>
                @if ($project['liveUrl'] || $project['repositoryUrl'])
                    <div class="reveal flex flex-wrap gap-3 lg:justify-end" style="--delay: 180ms">
                        @if ($project['liveUrl'])
                            <a href="{{ $project['liveUrl'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary">{{ __('landing.project.live') }}<x-icon name="arrow-up-right" :size="18" /></a>
                        @endif
                        @if ($project['repositoryUrl'])
                            <a href="{{ $project['repositoryUrl'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-ghost"><x-icon name="github" :size="18" />{{ __('landing.project.repo') }}</a>
                        @endif
                    </div>
                @endif
            </div>

            @if ($meta)
                <dl class="reveal mt-12 grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-line bg-line md:grid-cols-4">
                    @foreach ($meta as $key => $value)
                        <div class="bg-canvas/90 px-5 py-4">
                            <dt class="font-mono text-xs uppercase tracking-[.12em] text-fg-3">{{ __('landing.project.'.$key) }}</dt>
                            <dd class="mt-1.5 font-medium">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </header>

        @if ($project['thumbnailUrl'])
            <div class="container-x mt-10">
                <div class="reveal overflow-hidden rounded-[1.5rem] border border-line bg-canvas-2">
                    <img src="{{ $project['thumbnailUrl'] }}" alt="{{ __('landing.thumbnail', ['title' => $project['title']]) }}" width="1600" height="1000" fetchpriority="high" class="w-full object-cover">
                </div>
            </div>
        @endif

        <div class="container-x section grid gap-14 lg:grid-cols-[1fr_300px]">
            <div class="min-w-0">
                @if (trim(strip_tags($project['descriptionHtml'])) !== '')
                    <h2 class="sr-only">{{ __('landing.project.overview') }}</h2>
                    {{-- Sanitised on the server: raw HTML stripped, unsafe links removed (Project::descriptionHtml). --}}
                    <div class="prose-project reveal">{!! $project['descriptionHtml'] !!}</div>
                @endif

                @if ($project['gallery'])
                    <section class="mt-16" aria-labelledby="gallery-title">
                        <h2 id="gallery-title" class="font-mono text-xs uppercase tracking-[.14em] text-fg-3">{{ __('landing.project.gallery') }}</h2>
                        <ul class="mt-5 grid gap-4 sm:grid-cols-2">
                            @foreach ($project['gallery'] as $image)
                                <li class="reveal">
                                    <a href="{{ $image }}" target="_blank" rel="noopener" data-lightbox-item class="group block overflow-hidden rounded-2xl border border-line bg-canvas-2">
                                        <img src="{{ $image }}" alt="{{ __('landing.project.gallery_image', ['title' => $project['title'], 'n' => $loop->iteration]) }}" width="800" height="500"
                                            loading="lazy" decoding="async" class="aspect-[16/10] w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            <aside class="space-y-6 lg:sticky lg:top-28 lg:self-start">
                @if ($project['techStack'])
                    <div class="reveal card p-6">
                        <h2 class="font-mono text-xs uppercase tracking-[.14em] text-fg-3">{{ __('landing.project.stack') }}</h2>
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($project['techStack'] as $tech)@include('landing.partials.tech-chip', ['tech' => $tech])@endforeach
                        </div>
                    </div>
                @endif
                @if ($project['tools'])
                    <div class="reveal card p-6">
                        <h2 class="font-mono text-xs uppercase tracking-[.14em] text-fg-3">{{ __('landing.project.tools') }}</h2>
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($project['tools'] as $tool)<span class="chip">{{ $tool }}</span>@endforeach
                        </div>
                    </div>
                @endif
            </aside>
        </div>
    </article>

    @if ($next)
        <section class="border-t border-line" aria-label="{{ __('landing.project.next') }}">
            <a href="{{ \App\Support\Locales::url($locale, 'projects/'.$next['slug']) }}" class="container-x group flex items-center justify-between gap-6 py-14 md:py-20">
                <span>
                    <span class="eyebrow">{{ __('landing.project.next') }}</span>
                    <span class="mt-3 block text-[clamp(1.75rem,1.2rem+2vw,2.75rem)] font-semibold tracking-[-0.03em] transition-colors group-hover:text-accent">{{ $next['title'] }}</span>
                </span>
                <span class="icon-btn size-14 shrink-0 transition-transform group-hover:translate-x-1"><x-icon name="arrow-right" :size="22" /></span>
            </a>
        </section>
    @endif

    <dialog data-lightbox class="lightbox" aria-label="{{ __('landing.project.gallery') }}">
        <form method="dialog" class="absolute right-3 top-3">
            <button class="icon-btn bg-black/70 text-white border-white/20 hover:bg-black/80 hover:text-fg" aria-label="{{ __('landing.project.close') }}" data-lightbox-close><x-icon name="x" :size="20" /></button>
        </form>
        <img src="data:," alt="" class="max-h-[90vh] w-auto rounded-xl object-contain">
    </dialog>
@endsection
