<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $appSettings['theme'] }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen font-sans">
    <main class="flex min-h-screen items-center justify-center px-4 py-12">
        {{ $slot }}
    </main>
    @include('partials.toasts')
</body>
</html>
