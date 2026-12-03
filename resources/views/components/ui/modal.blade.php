{{-- Centered dialog bound to a boolean Livewire property: <x-ui.modal model="showForm" ...> --}}
@props(['model', 'title', 'description' => null, 'width' => 'max-w-lg'])
@php $titleId = 'dlg-'.Str::slug($model).'-title'; @endphp
<div x-data="{ open: $wire.entangle('{{ $model }}') }" x-show="open" x-cloak
    x-on:keydown.escape.window="open && (open = false)"
    class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="{{ $titleId }}">
    <div x-show="open" x-transition.opacity.duration.200ms class="absolute inset-0 bg-[var(--overlay)]" x-on:click="open = false"></div>
    <div x-show="open" x-trap.noscroll="open"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
        {{ $attributes->merge(['class' => "relative flex max-h-[calc(100vh-64px)] w-full $width flex-col rounded-panel border border-line bg-surface shadow-[var(--shadow-lg)]"]) }}>
        <div class="flex items-start justify-between gap-4 px-6 pt-6">
            <div>
                <h2 id="{{ $titleId }}" class="text-section-title">{{ $title }}</h2>
                @if ($description)<p class="text-caption mt-0.5">{{ $description }}</p>@endif
            </div>
            <x-ui.button variant="ghost" size="sm" square icon="x" x-on:click="open = false" aria-label="Close" />
        </div>
        <div class="overflow-y-auto px-6 py-6">{{ $slot }}</div>
        @isset($footer)
            <div class="flex justify-end gap-2 border-t border-line px-6 py-4">{{ $footer }}</div>
        @endisset
    </div>
</div>
