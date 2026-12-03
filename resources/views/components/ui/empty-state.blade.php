@props(['icon' => 'inbox', 'title', 'text' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-6 py-16 text-center']) }}>
    <span class="icon-circle size-12 bg-surface-muted text-fg-secondary"><x-icon :name="$icon" :size="24" /></span>
    <h3 class="mt-4 text-[16px] font-semibold leading-6">{{ $title }}</h3>
    @if ($text)<p class="mt-1 max-w-sm text-fg-secondary">{{ $text }}</p>@endif
    @if ($slot->isNotEmpty())<div class="mt-6">{{ $slot }}</div>@endif
</div>
