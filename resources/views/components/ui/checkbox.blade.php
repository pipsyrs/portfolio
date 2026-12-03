@props(['label', 'description' => null])
<label class="inline-flex cursor-pointer items-start gap-2.5">
    <input type="checkbox" {{ $attributes->merge(['class' => 'checkbox mt-0.5']) }}>
    <span>
        <span class="block text-label">{{ $label }}</span>
        @if ($description)<span class="block text-caption">{{ $description }}</span>@endif
    </span>
</label>
