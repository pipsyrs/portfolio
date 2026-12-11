<footer class="border-t border-line">
    <div class="container-x flex flex-col gap-6 py-10 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="font-semibold tracking-tight">{{ $content['site']['name'] }} Test</p>
            @if ($content['site']['tagline'])
                <p class="mt-1 text-sm text-fg-2">{{ $content['site']['tagline'] }}</p>
            @endif
            <p class="mt-3 text-xs text-fg-3">© {{ now()->year }} {{ $name }}. {{ __('landing.footer.rights') }}</p>
        </div>
        <div class="flex items-center gap-3">
            @include('landing.partials.language-switch', ['group' => 'footer'])
            <a href="#main" class="icon-btn" aria-label="{{ __('landing.footer.top') }}" title="{{ __('landing.footer.top') }}"><x-icon name="arrow-up" :size="18" /></a>
        </div>
    </div>
</footer>
