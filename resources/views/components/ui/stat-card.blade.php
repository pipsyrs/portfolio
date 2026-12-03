@props(['label', 'value', 'icon', 'tone' => 'accent', 'caption' => null])
@php
    $tones = [
        'accent' => 'bg-accent-soft text-accent',
        'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning',
        'neutral' => 'bg-surface-muted text-fg-secondary',
    ];
@endphp
<div {{ $attributes->merge(['class' => 'card flex items-start gap-4 p-6']) }}>
    <span class="icon-circle size-11 {{ $tones[$tone] ?? $tones['neutral'] }}"><x-icon :name="$icon" /></span>
    <div class="min-w-0">
        <p class="text-label text-fg-secondary">{{ $label }}</p>
        <p class="mt-1 text-[28px] font-semibold leading-9 tracking-tight tabular-nums">{{ $value }}</p>
        @if ($caption)<p class="text-caption mt-1">{{ $caption }}</p>@endif
    </div>
</div>
