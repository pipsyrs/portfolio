{{-- Links work without JS; landing.js swaps the page in place (data-locale-link). --}}
<div class="flex h-9 items-center rounded-full border border-line p-1 font-mono text-[12px]" role="group" aria-label="{{ __('landing.nav.language') }}" data-locale-group="{{ $group }}">
    @foreach ($alternates as $code => $url)
        <a href="{{ $url }}" hreflang="{{ $code }}" lang="{{ $code }}" title="{{ \App\Support\Locales::SUPPORTED[$code] }}" data-locale-link
            @if ($code === app()->getLocale()) aria-current="true" @endif
            class="grid h-7 min-w-9 place-items-center rounded-full px-2 uppercase transition-colors duration-300 {{ $code === app()->getLocale() ? 'bg-contrast text-on-contrast' : 'text-fg-2 hover:text-fg' }}">{{ $code }}</a>
    @endforeach
</div>
