@props(['items', 'max' => 3])
<div class="flex flex-wrap gap-1.5">
    @foreach ($items->take($max) as $tech)
        <span class="chip">
            @if ($tech->color)<span class="size-2 rounded-full" style="background: {{ $tech->color }}"></span>@endif
            {{ $tech->name }}
        </span>
    @endforeach
    @if ($items->count() > $max)
        <span class="chip" title="{{ $items->slice($max)->pluck('name')->implode(', ') }}">+{{ $items->count() - $max }}</span>
    @endif
    @if ($items->isEmpty())<span class="text-fg-muted">—</span>@endif
</div>
