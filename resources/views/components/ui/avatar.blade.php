@props(['src' => null, 'name' => '', 'size' => 32, 'rounded' => 'full'])
@php
    $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $radius = $rounded === 'full' ? 'rounded-full' : 'rounded-control';
@endphp
<span {{ $attributes->merge(['class' => "inline-grid shrink-0 place-items-center overflow-hidden bg-accent-soft font-semibold text-accent $radius"]) }}
    style="width: {{ (int) $size }}px; height: {{ (int) $size }}px; font-size: {{ max(11, (int) ($size * 0.38)) }}px">
    @if ($src)
        <img src="{{ $src }}" alt="{{ $name }}" width="{{ (int) $size }}" height="{{ (int) $size }}" class="size-full object-cover" loading="lazy">
    @else
        <span aria-hidden="true">{{ $initials ?: '?' }}</span><span class="sr-only">{{ $name }}</span>
    @endif
</span>
