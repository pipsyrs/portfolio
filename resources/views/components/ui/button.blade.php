@props(['variant' => 'primary', 'size' => 'md', 'icon' => null, 'href' => null, 'type' => 'button', 'loading' => null, 'square' => false])
@php
    $classes = 'btn btn-'.$variant.($size === 'sm' ? ' btn-sm' : '').($square ? ' btn-icon' : '');
    $iconSize = $size === 'sm' ? 16 : 18;
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" :size="$iconSize" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}
        @if ($loading) wire:loading.attr="disabled" wire:target="{{ $loading }}" @endif>
        @if ($loading)
            <x-icon name="loader" :size="$iconSize" class="animate-spin" wire:loading wire:target="{{ $loading }}" />
        @endif
        @if ($icon)
            <x-icon :name="$icon" :size="$iconSize" :wire:loading.remove="$loading ? true : null" :wire:target="$loading" />
        @endif
        {{ $slot }}
    </button>
@endif
