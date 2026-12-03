@props(['label', 'description' => null])
<label class="flex cursor-pointer items-start justify-between gap-4">
    <span>
        <span class="block text-label">{{ $label }}</span>
        @if ($description)<span class="mt-0.5 block text-caption">{{ $description }}</span>@endif
    </span>
    <input type="checkbox" role="switch" {{ $attributes->merge(['class' => 'toggle mt-0.5']) }}>
</label>
