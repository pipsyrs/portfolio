@props(['placeholder' => 'Search…'])
<div {{ $attributes->only('class')->merge(['class' => 'control-group w-full max-w-xs']) }}>
    <x-icon name="search" :size="18" />
    <input type="search" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}"
        {{ $attributes->except('class')->merge(['class' => 'control']) }}>
</div>
