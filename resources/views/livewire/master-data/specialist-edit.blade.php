<x-ui.form-page :$record :$entity :$heading :$indexRoute back="Specialist" description="An area of expertise you highlight across your site.">
    <x-ui.card title="Specialist details">
        <div class="space-y-5">
            <x-ui.input label="Name" wire:model="form.name" placeholder="e.g. Performance Optimisation" />
            <x-ui.rich-editor label="Description" wire:model="form.description" compact optional />
        </div>
    </x-ui.card>

    <x-slot:aside>
        <x-ui.card title="Icon">
            <x-ui.icon-picker wire:model="form.icon" :icons="$icons" />
        </x-ui.card>
    </x-slot:aside>
</x-ui.form-page>
