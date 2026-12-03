@props(['label' => null, 'hint' => null, 'optional' => false, 'max' => null, 'rows' => 4])
@php
    $model = $attributes->wire('model')->value();
    $id = $attributes->get('id') ?? 'f-'.Str::slug($model ?: Str::random(6));
    $invalid = $model && $errors->has($model);
@endphp
<x-ui.field :label="$label" :for="$id" :error="$model" :hint="$hint" :optional="$optional" :class="$attributes->get('class')"
    x-data="{ typed: null, get n() { return {{ $model ? 'String($wire.$get('.Js::from($model).') ?? \'\').length' : '(this.typed ?? \'\').length' }} } }">
    <textarea id="{{ $id }}" x-on:input="typed = $event.target.value" rows="{{ $rows }}"
        @if ($max) maxlength="{{ $max }}" @endif
        {{ $attributes->except(['class', 'id'])->merge(['class' => 'control']) }}
        @if ($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif></textarea>
    @if ($max)
        <p class="mt-1 text-right text-caption" aria-live="polite"><span x-text="n">0</span>/{{ $max }}</p>
    @endif
</x-ui.field>
