{{-- One tech/tool chip: logo when uploaded, otherwise a dot in the tech's colour (strict hex only). --}}
@php $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($tech['color'] ?? '')) ? $tech['color'] : null; @endphp
<span class="chip">
    @if (! empty($tech['logoUrl']))
        <img src="{{ $tech['logoUrl'] }}" alt="" width="14" height="14" loading="lazy" class="size-3.5 object-contain">
    @else
        <span class="chip-dot" @if ($color) style="--dot: {{ $color }}" @endif aria-hidden="true"></span>
    @endif
    {{ $tech['name'] }}
</span>
