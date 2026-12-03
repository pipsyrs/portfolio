@php
    // Rendered by Laravel's exception handler (errors/4xx, errors/5xx), outside any controller.
    $code = $exception->getStatusCode();
    $segment = request()->segment(1);
    $prefixed = \App\Support\Locales::isSupported($segment);
    if ($prefixed) {
        app()->setLocale($segment);
    }
    $locale = app()->getLocale();
    $home = url($prefixed ? $segment : '/');

    // Branding comes from the cached content, but never on 5xx: the database may be what failed.
    $site = $code < 500 ? rescue(fn () => \App\Support\PortfolioContent::portfolio($locale)['site'], null, false) : null;
    $siteName = $site['name'] ?? config('app.name');
    $brand = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($site['accentColor'] ?? '')) ? $site['accentColor'] : '#4F46E5';

    $key = Lang::has("errors.codes.$code") ? "errors.codes.$code" : ($code < 500 ? 'errors.client' : 'errors.server');
    $title = __("$key.title");
    $statusText = \Symfony\Component\HttpFoundation\Response::$statusTexts[$code] ?? '';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" class="dark" style="--brand: {{ $brand }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#06080d">
    <meta name="robots" content="noindex, nofollow">
    @include('landing.partials.theme-init')
    <link rel="icon" href="{{ $site['faviconUrl'] ?? '/favicon.ico' }}">
    <title>{{ $code }} — {{ $title }} · {{ $siteName }}</title>
    <meta name="description" content="{{ __("$key.text") }}">
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body class="min-h-screen font-sans antialiased">
    <div class="backdrop" aria-hidden="true"><span class="orb orb-a"></span><span class="orb orb-b"></span><span class="orb orb-c"></span></div>

    <div class="flex min-h-screen flex-col">
        <header class="container-x flex h-[72px] items-center justify-between gap-4">
            <a href="{{ $home }}" class="flex min-w-0 items-center gap-3 font-semibold tracking-tight">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl border border-line-strong bg-tint/5 font-mono text-sm text-accent" aria-hidden="true">{{ Str::upper(Str::substr($siteName, 0, 1)) }}</span>
                <span class="truncate text-[15px]">{{ $siteName }}</span>
            </a>
            @include('landing.partials.theme-toggle')
        </header>

        <main id="main" class="container-x grid flex-1 place-items-center py-16">
            <div class="w-full max-w-xl text-center">
                <p class="error-code text-gradient font-mono text-[clamp(6rem,4rem+12vw,11rem)] font-semibold leading-none tracking-[-0.06em]" aria-hidden="true">{{ $code }}</p>
                <p class="eyebrow mt-6 justify-center">{{ __('errors.eyebrow', ['code' => $code]) }}</p>
                <h1 class="mt-4 text-[clamp(1.75rem,1.3rem+2vw,2.5rem)] font-semibold leading-tight tracking-[-0.03em] text-balance">{{ $title }}</h1>
                <p class="mx-auto mt-4 max-w-md text-lg text-fg-2 text-pretty">{{ __("$key.text") }}</p>

                <div class="card terminal mx-auto mt-10 max-w-md overflow-hidden p-5 text-left text-fg-2" aria-hidden="true">
                    <p class="truncate"><span class="c">$</span> curl -I {{ Str::limit('/'.ltrim(rawurldecode(request()->path()), '/'), 48) }}</p>
                    <p><span class="k">HTTP/1.1</span> <span class="s">{{ $code }} {{ $statusText }}</span></p>
                    <p><span class="c">$</span> <span class="caret"></span></p>
                </div>

                <div class="mt-10 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ $home }}" class="btn btn-primary"><x-icon name="arrow-left" :size="18" />{{ __('errors.home') }}</a>
                    <button type="button" class="btn btn-ghost no-js-hidden" data-back="{{ $home }}">{{ __('errors.back') }}</button>
                </div>
            </div>
        </main>

        <footer class="container-x py-8 text-center text-xs text-fg-3">© {{ now()->year }} {{ $siteName }}</footer>
    </div>
</body>
</html>
