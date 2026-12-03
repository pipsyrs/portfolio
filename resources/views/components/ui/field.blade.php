@props(['label' => null, 'for' => null, 'error' => null, 'hint' => null, 'optional' => false])
<div {{ $attributes }}>
    @if ($label)
        <label for="{{ $for }}" class="field-label">
            {{ $label }}@if ($optional) <span class="font-normal text-fg-muted">(optional)</span>@endif
        </label>
    @endif
    {{ $slot }}
    @if ($error && $errors->has($error))
        <p class="field-error" id="{{ $for }}-error">{{ $errors->first($error) }}</p>
    @elseif ($hint)
        <p class="field-hint">{{ $hint }}</p>
    @endif
</div>
