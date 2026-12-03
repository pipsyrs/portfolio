@props(['label' => 'Icon', 'icons' => []])
@php $model = $attributes->wire('model')->value(); @endphp
<x-ui.field :label="$label" :error="$model">
    <div class="grid grid-cols-8 gap-2" role="radiogroup" aria-label="{{ $label }}">
        @foreach ($icons as $key => $name)
            <label class="relative" title="{{ $name }}">
                <input type="radio" value="{{ $key }}" {{ $attributes->whereStartsWith('wire:model') }} class="peer sr-only">
                <span class="grid h-10 cursor-pointer place-items-center rounded-control border border-line text-fg-secondary transition-colors hover:bg-surface-muted peer-checked:border-accent peer-checked:bg-accent-soft peer-checked:text-accent peer-focus-visible:ring-2 peer-focus-visible:ring-accent">
                    <x-icon :name="$key" />
                </span>
                <span class="sr-only">{{ $name }}</span>
            </label>
        @endforeach
    </div>
</x-ui.field>
