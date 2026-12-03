<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ $appSettings['site_name'] }} Admin</title>
<meta name="description" content="Admin dashboard for managing the {{ $appSettings['site_name'] }} portfolio website.">
<meta name="robots" content="noindex, nofollow">
<meta name="color-scheme" content="light dark">
@if ($appSettings['favicon_path'])
    <link rel="icon" href="{{ Storage::disk('public')->url($appSettings['favicon_path']) }}">
@else
    <link rel="icon" href="/favicon.ico">
@endif
{{-- Apply theme and sidebar state before first paint to avoid a flash. --}}
<script>
    (function () {
        var d = document.documentElement, t, c;
        try { t = localStorage.getItem('theme'); c = localStorage.getItem('sidebar-collapsed'); } catch (e) {}
        t = t || d.dataset.theme || 'system';
        d.classList.toggle('dark', t === 'dark' || (t === 'system' && matchMedia('(prefers-color-scheme: dark)').matches));
        if (c === 'true') d.dataset.sidebar = 'collapsed';
    })();
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
@if ($accentCss = \App\Support\Theme::accentCss($appSettings['accent_color']))
    <style>{!! $accentCss !!}</style>
@endif
