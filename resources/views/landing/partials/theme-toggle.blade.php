{{-- aria-pressed reflects dark mode; landing.js keeps it in sync and animates the switch. --}}
<button type="button" class="icon-btn" data-theme-toggle aria-pressed="true" aria-label="{{ __('landing.theme.dark') }}" title="{{ __('landing.theme.toggle') }}">
    <x-icon name="sun" :size="18" class="theme-icon-sun" />
    <x-icon name="moon" :size="18" class="theme-icon-moon" />
</button>
