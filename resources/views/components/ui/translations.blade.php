{{-- Collapsible inputs for the secondary language. Alpine keeps it open across Livewire re-renders. --}}
@props(['prefix' => 'translations', 'id' => null])
@php
    $locale = \App\Support\Locales::secondary();
    $language = \App\Support\Locales::SUPPORTED[$locale];
    $base = \App\Support\Locales::SUPPORTED[\App\Support\Locales::default()];
    $id ??= 'tr-'.Str::slug($prefix);
    $hasErrors = $errors->has($prefix.'.*');
@endphp
<section x-data="{ open: @js($hasErrors) }" {{ $attributes->merge(['class' => 'rounded-card border border-line']) }}>
    <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open" aria-controls="{{ $id }}"
        class="flex w-full items-center gap-3 rounded-card px-4 py-3 text-left transition-colors hover:bg-surface-muted">
        <span class="icon-circle size-8 bg-accent-soft text-accent"><x-icon name="globe" :size="16" /></span>
        <span class="min-w-0 flex-1">
            <span class="block text-label">Translation · {{ $language }}</span>
            <span class="block text-caption">
                @if (\App\Support\DeepL::configured())
                    Leave empty to translate automatically with DeepL after saving. Text you type here is kept.
                @else
                    Optional. Empty fields show the {{ $base }} text.
                @endif
            </span>
        </span>
        <x-icon name="chevron-down" :size="18" class="text-fg-muted transition-transform" x-bind:class="open && 'rotate-180'" />
    </button>
    <div id="{{ $id }}" x-show="open" x-cloak lang="{{ $locale }}" class="space-y-5 border-t border-line p-4">
        {{ $slot }}
    </div>
</section>
