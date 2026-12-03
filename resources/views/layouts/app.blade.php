<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $appSettings['theme'] }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen font-sans">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[80] focus:rounded-control focus:bg-surface focus:px-4 focus:py-2 focus:shadow">Skip to content</a>

    <div class="flex min-h-screen">
        @persist('sidebar')
            @include('partials.sidebar')
        @endpersist

        <div class="flex min-w-0 flex-1 flex-col">
            @include('partials.topbar')
            <main id="main" class="flex-1 px-8 py-8">
                <div class="mx-auto w-full max-w-[1200px]">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    @include('partials.toasts')
    @include('partials.logout-dialog')
    @include('partials.file-viewer')
</body>
</html>
