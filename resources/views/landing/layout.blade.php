@php
    $site = $content['site'];
    $profile = $content['profile'] ?? [];
    $locale = app()->getLocale();
    $name = $profile['fullName'] ?? $site['name'];
    $brand = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $site['accentColor']) ? $site['accentColor'] : '#4F46E5';
    $gaId = preg_match('/^G-[A-Z0-9]{4,16}$/', (string) $site['googleAnalyticsId']) ? $site['googleAnalyticsId'] : null;
    // Pages pass pageTitle/pageDescription/pageImage/ogType through @extends data.
    $title = ($pageTitle ?? null) ?: ($site['metaTitle'] ?: $name.' — '.($profile['headline'] ?? $site['name']));
    $description = ($pageDescription ?? null) ?: ($site['metaDescription'] ?: ($profile['bio'] ?? $site['tagline']));
    $image = ($pageImage ?? null) ?: ($site['ogImageUrl'] ?? $profile['avatarUrl'] ?? null);
    $canonical = $alternates[$locale];
    $home = \App\Support\Locales::url($locale);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" class="dark" style="--brand: {{ $brand }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#06080d">
    {{-- Theme before first paint: dark unless the visitor chose light. Also flags JS for progressive enhancements. --}}
    <script>(function(d){var t;try{t=localStorage.getItem('landing-theme')}catch(e){}d.classList.add('js');if(t==='light'){d.classList.remove('dark');d.querySelector('meta[name=theme-color]').content='#f6f7fb'}})(document.documentElement)</script>
    <link rel="icon" href="{{ $site['faviconUrl'] ?? '/favicon.ico' }}">

    {{-- Per-page tags (data-head) are replaced when the language switches without a reload. --}}
    <title>{{ $title }}</title>
    <meta name="description" content="{{ Str::limit(strip_tags((string) $description), 160) }}" data-head>
    <link rel="canonical" href="{{ $canonical }}" data-head>
    @foreach ($alternates as $code => $url)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ $url }}" data-head>
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $alternates[\App\Support\Locales::default()] }}" data-head>
    <meta property="og:type" content="{{ $ogType ?? 'website' }}" data-head>
    <meta property="og:site_name" content="{{ $site['name'] }}" data-head>
    <meta property="og:title" content="{{ $title }}" data-head>
    <meta property="og:description" content="{{ Str::limit(strip_tags((string) $description), 200) }}" data-head>
    <meta property="og:url" content="{{ $canonical }}" data-head>
    <meta property="og:locale" content="{{ $locale === 'id' ? 'id_ID' : 'en_US' }}" data-head>
    @if ($image)
        <meta property="og:image" content="{{ $image }}" data-head>
    @endif
    <meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}" data-head>
    <meta name="twitter:title" content="{{ $title }}" data-head>
    <meta name="twitter:description" content="{{ Str::limit(strip_tags((string) $description), 200) }}" data-head>
    @if ($image)
        <meta name="twitter:image" content="{{ $image }}" data-head>
    @endif

    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
    @stack('head')

    @if ($gaId)
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config',@js($gaId))</script>
    @endif
</head>
<body class="min-h-screen font-sans antialiased">
    <div class="backdrop" aria-hidden="true"></div>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-full focus:bg-contrast focus:px-4 focus:py-2 focus:text-on-contrast">{{ __('landing.skip') }}</a>

    @include('landing.partials.header', ['home' => $home, 'name' => $name])

    <main id="main">
        @yield('main')
    </main>

    @include('landing.partials.footer', ['home' => $home, 'name' => $name])
</body>
</html>
