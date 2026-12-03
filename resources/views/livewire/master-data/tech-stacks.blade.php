<x-master-data.page title="Tech Stack" description="Languages, frameworks and libraries you can tag on projects and careers." entity="Tech Stack" icon="code" :items="$items" :has-any="$hasAny" :cols="4">
    <x-slot:head><th scope="col">Name</th><th scope="col">Type</th><th scope="col">Brand color</th></x-slot:head>
    <x-slot:rows>
        @foreach ($items as $item)
            <tr wire:key="tech-{{ $item->id }}">
                <td><x-master-data.logo :item="$item" /></td>
                <td><x-ui.badge>{{ $item->type->label() }}</x-ui.badge></td>
                <td>
                    @if ($item->color)
                        <span class="inline-flex items-center gap-2 font-mono text-[12px] text-fg-secondary"><span class="size-4 rounded border border-line" style="background: {{ $item->color }}"></span>{{ $item->color }}</span>
                    @else<span class="text-fg-muted">—</span>@endif
                </td>
                <x-master-data.actions :id="$item->id" :name="$item->name" />
            </tr>
        @endforeach
    </x-slot:rows>

    <x-ui.modal model="showForm" :title="$form->isNew() ? 'Add tech stack' : 'Edit tech stack'">
        <form id="tech-form" wire:submit="save" class="space-y-5">
            <x-ui.input label="Name" wire:model="form.name" placeholder="e.g. Laravel" />
            <x-ui.select label="Type" wire:model="form.type" :options="$typeOptions" />
            <x-ui.field label="Brand color" for="f-form-color" error="form.color">
                <div class="flex items-center gap-2">
                    <input type="color" wire:model.live="form.color" class="h-10 w-12 cursor-pointer rounded-control border border-line bg-surface p-1" aria-label="Pick color">
                    <input id="f-form-color" type="text" wire:model.live.debounce.300ms="form.color" class="control font-mono" maxlength="7" placeholder="#4F46E5" @error('form.color') aria-invalid="true" @enderror>
                </div>
            </x-ui.field>
            <x-ui.dropzone label="Logo" wire:model="form.logo" :preview="$logoPreview" hint="Square PNG, JPG or WebP · max 1 MB" optional />
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="open = false">Cancel</x-ui.button>
            <x-ui.button type="submit" form="tech-form" loading="save">Save</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</x-master-data.page>
