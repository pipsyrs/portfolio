@php
    $nav = array_filter([
        'about' => filled($content['profile']['about'] ?? null) || filled($content['profile']['bio'] ?? null),
        'services' => $content['services'] !== [],
        'work' => $content['projects'] !== [],
        'experience' => $content['careers'] !== [],
        'certifications' => $content['certifications'] !== [],
        'stack' => $content['techStacks'] !== [] || $content['infraTools'] !== [],
    ]);
@endphp
<header data-header class="site-header fixed inset-x-0 top-0 z-50">
    <div class="container-x flex h-[72px] items-center gap-4">
        <a href="{{ $home }}" class="group flex min-w-0 items-center gap-3" aria-label="{{ $name }} — {{ __('landing.nav.home') }}">
            @if ($content['site']['logoUrl'])
                <img src="{{ $content['site']['logoUrl'] }}" alt="" width="36" height="36" class="size-9 rounded-xl object-cover">
            @else
                <span class="grid size-9 shrink-0 place-items-center rounded-xl border border-line-strong bg-tint/5 font-mono text-sm font-semibold text-accent transition-colors group-hover:border-accent" aria-hidden="true">
                    {{ Str::upper(Str::substr($name, 0, 1)) }}
                </span>
            @endif
            <span class="truncate text-[15px] font-semibold tracking-tight">{{ $content['site']['name'] }}</span>
        </a>

        <nav aria-label="{{ __('landing.nav.label') }}" class="ml-auto hidden items-center gap-1 lg:flex">
            @foreach (array_keys($nav) as $key)
                <a href="{{ $home }}#{{ $key }}" class="nav-link" data-nav-link>{{ __('landing.nav.'.$key) }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-2 lg:ml-2">
            @include('landing.partials.language-switch', ['group' => 'header'])
            @include('landing.partials.theme-toggle')
            <a href="{{ $home }}#contact" class="btn btn-primary btn-sm hidden sm:inline-flex">{{ __('landing.nav.contact') }}<x-icon name="arrow-right" :size="16" /></a>
            <button type="button" class="icon-btn lg:hidden" data-menu-button aria-expanded="false" aria-controls="mobile-menu"
                aria-label="{{ __('landing.nav.menu') }}" data-label-open="{{ __('landing.nav.menu') }}" data-label-close="{{ __('landing.nav.close') }}">
                <x-icon name="menu" :size="20" />
            </button>
        </div>
    </div>

    <div id="mobile-menu" data-menu hidden class="border-t border-line bg-canvas/95 backdrop-blur-xl lg:hidden">
        <nav aria-label="{{ __('landing.nav.label') }}" class="container-x flex h-[calc(100dvh-72px)] flex-col gap-1 py-6">
            @foreach (array_keys($nav) as $key)
                <a href="{{ $home }}#{{ $key }}" class="rounded-2xl px-4 py-3 text-2xl font-semibold tracking-tight text-fg-2 transition-colors hover:bg-tint/5 hover:text-fg">{{ __('landing.nav.'.$key) }}</a>
            @endforeach
            <a href="{{ $home }}#contact" class="btn btn-primary mt-auto w-full">{{ __('landing.nav.contact') }}<x-icon name="arrow-right" :size="16" /></a>
        </nav>
    </div>
</header>
