@props(['id', 'name'])
<td>
    <div class="flex justify-end gap-1">
        <x-ui.button variant="ghost" size="sm" square icon="pencil" wire:click="edit({{ $id }})" aria-label="Edit {{ $name }}" />
        <x-ui.button variant="ghost" size="sm" square icon="trash" wire:click="confirmDelete({{ $id }})" aria-label="Delete {{ $name }}" />
    </div>
</td>
