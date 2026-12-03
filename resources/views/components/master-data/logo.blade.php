@props(['item'])
<div class="flex items-center gap-3">
    @if ($item->logo_path)
        <span class="thumb size-9"><img src="{{ \App\Support\Uploads::url($item->logo_path) }}" alt="" loading="lazy"></span>
    @else
        <x-ui.avatar :name="$item->name" :size="36" rounded="control" class="!bg-surface-muted !text-fg-secondary" />
    @endif
    <span class="font-medium">{{ $item->name }}</span>
</div>
