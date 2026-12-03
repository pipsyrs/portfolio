@props(['label' => null, 'hint' => null, 'optional' => false, 'options' => [], 'placeholder' => null])
@php
    $model = $attributes->wire('model')->value();
    $id = $attributes->get('id') ?? 'f-'.Str::slug($model ?: Str::random(6));
    $invalid = $model && $errors->has($model);
@endphp
<x-ui.field :label="$label" :for="$id" :error="$model" :hint="$hint" :optional="$optional" :class="$attributes->get('class')">
    <select id="{{ $id }}" {{ $attributes->except(['class', 'id'])->merge(['class' => 'control']) }}
        @if ($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
        @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}">{{ $text }}</option>
        @endforeach
    </select>
</x-ui.field>
