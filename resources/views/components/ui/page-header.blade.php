@props(['title', 'description' => null])
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        <h1 class="text-page-title">{{ $title }}</h1>
        @if ($description)<p class="mt-1 text-fg-secondary">{{ $description }}</p>@endif
    </div>
    @if ($slot->isNotEmpty())<div class="flex items-center gap-2">{{ $slot }}</div>@endif
</div>
