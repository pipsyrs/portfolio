<x-master-data.page title="Specialist" description="Areas of expertise you highlight across your site." entity="Specialist" icon="target" :items="$items" :has-any="$hasAny" :cols="3">
    <x-slot:head><th scope="col">Name</th><th scope="col">Description</th></x-slot:head>
    <x-slot:rows>
        @foreach ($items as $item)
            <tr wire:key="spec-{{ $item->id }}">
                <td>
                    <div class="flex items-center gap-3">
                        <span class="icon-circle size-9 bg-accent-soft text-accent"><x-icon :name="$item->icon" :size="18" /></span>
                        <span class="font-medium">{{ $item->name }}</span>
                    </div>
                </td>
                <td class="max-w-md truncate text-fg-secondary">{{ $item->description ?: '—' }}</td>
                <x-master-data.actions :id="$item->id" :name="$item->name" />
            </tr>
        @endforeach
    </x-slot:rows>

    <x-ui.modal model="showForm" :title="$form->isNew() ? 'Add specialist' : 'Edit specialist'" width="max-w-xl">
        <form id="spec-form" wire:submit="save" class="space-y-5">
            <x-ui.input label="Name" wire:model="form.name" placeholder="e.g. Performance Optimisation" />
            <x-ui.textarea label="Short description" wire:model="form.description" :max="255" rows="3" optional />
            <x-ui.icon-picker wire:model="form.icon" :icons="$icons" />
            <x-ui.translations prefix="form.translations">
                <x-ui.input label="Name" wire:model="form.translations.name" optional />
                <x-ui.textarea label="Short description" wire:model="form.translations.description" :max="255" rows="3" optional />
            </x-ui.translations>
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="open = false">Cancel</x-ui.button>
            <x-ui.button type="submit" form="spec-form" loading="save">Save</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</x-master-data.page>
