@if ($appSettings['logo_path'])
    <img src="{{ Storage::disk('public')->url($appSettings['logo_path']) }}" alt="" width="36" height="36" class="size-9 shrink-0 rounded-control object-cover">
@else
    <span class="grid size-9 shrink-0 place-items-center rounded-control bg-accent text-on-accent" aria-hidden="true">
        <x-icon name="code" :size="20" />
    </span>
@endif
