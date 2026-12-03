<x-master-data.page title="Infra & Tools" description="Cloud, servers, CI/CD and databases you work with." entity="Infra Tool" icon="server" :items="$items" :has-any="$hasAny" :cols="3">
    <x-slot:head><th scope="col">Name</th><th scope="col">Category</th></x-slot:head>
    <x-slot:rows>
        @foreach ($items as $item)
            <tr wire:key="infra-{{ $item->id }}">
                <td><x-master-data.logo :item="$item" /></td>
                <td><x-ui.badge>{{ $item->category->label() }}</x-ui.badge></td>
                <x-master-data.actions :id="$item->id" :name="$item->name" />
            </tr>
        @endforeach
    </x-slot:rows>

    <x-ui.modal model="showForm" :title="$form->isNew() ? 'Add infra tool' : 'Edit infra tool'">
        <form id="infra-form" wire:submit="save" class="space-y-5">
            <x-ui.input label="Name" wire:model="form.name" placeholder="e.g. Docker" />
            <x-ui.select label="Category" wire:model="form.category" :options="$categoryOptions" />
            <x-ui.dropzone label="Logo" wire:model="form.logo" :preview="$logoPreview" hint="Square PNG, JPG or WebP · max 1 MB" optional />
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="open = false">Cancel</x-ui.button>
            <x-ui.button type="submit" form="infra-form" loading="save">Save</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</x-master-data.page>
