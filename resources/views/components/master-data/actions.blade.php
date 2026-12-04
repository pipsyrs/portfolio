@props(['edit', 'id', 'name'])
<td>
    <div class="flex justify-end gap-1">
        <x-ui.button variant="ghost" size="sm" square icon="pencil" :href="$edit" wire:navigate aria-label="Edit {{ $name }}" />
        <x-ui.button variant="ghost" size="sm" square icon="trash" wire:click="confirmDelete({{ $id }})" aria-label="Delete {{ $name }}" />
    </div>
</td>
