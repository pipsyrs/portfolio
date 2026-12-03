@props(['label' => null, 'icon' => null, 'hint' => null, 'optional' => false, 'type' => 'text'])
@php
    $model = $attributes->wire('model')->value();
    $id = $attributes->get('id') ?? 'f-'.Str::slug($model ?: Str::random(6));
    $invalid = $model && $errors->has($model);
@endphp
<x-ui.field :label="$label" :for="$id" :error="$model" :hint="$hint" :optional="$optional" :class="$attributes->get('class')">
    @if ($icon)<div class="control-group"><x-icon :name="$icon" :size="18" />@endif
    <input id="{{ $id }}" type="{{ $type }}"
        {{ $attributes->except(['class', 'id'])->merge(['class' => 'control']) }}
        @if ($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @if ($icon)</div>@endif
</x-ui.field>
