<x-ui.form-page :$record :$entity :$heading :$indexRoute back="Infra & Tools" description="A cloud, server, CI/CD or database tool you work with."
    delete-message="It will also be removed from any project that uses it.">
    <x-ui.card title="Infra tool details">
        <div class="space-y-5">
            <x-ui.input label="Name" wire:model="form.name" placeholder="e.g. Docker" />
            <x-ui.select label="Category" wire:model="form.category" :options="$categoryOptions" />
        </div>
    </x-ui.card>

    <x-slot:aside>
        <x-ui.card title="Logo">
            <x-ui.dropzone wire:model="form.logo" :preview="$logoPreview" hint="Square PNG, JPG or WebP · max 1 MB" optional />
        </x-ui.card>
    </x-slot:aside>
</x-ui.form-page>
