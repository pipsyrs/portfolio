@props(['name', 'size' => 20])
<svg {{ $attributes->merge(['class' => 'icon shrink-0']) }} xmlns="http://www.w3.org/2000/svg" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! config('icons.'.$name, config('icons.circle')) !!}</svg>
