<x-ui.form-page :$record :$entity :$heading :$indexRoute back="Tech Stack" description="A language, framework or library you can tag on projects and careers."
    delete-message="It will also be removed from any project or career that uses it.">
    <x-ui.card title="Tech stack details">
        <div class="space-y-5">
            <x-ui.input label="Name" wire:model="form.name" placeholder="e.g. Laravel" />
            <x-ui.select label="Type" wire:model="form.type" :options="$typeOptions" />
            <x-ui.field label="Brand color" for="f-form-color" error="form.color">
                <div class="flex items-center gap-2">
                    <input type="color" wire:model.live="form.color" class="h-10 w-12 cursor-pointer rounded-control border border-line bg-surface p-1" aria-label="Pick color">
                    <input id="f-form-color" type="text" wire:model.live.debounce.300ms="form.color" class="control font-mono" maxlength="7" placeholder="#4F46E5" @error('form.color') aria-invalid="true" @enderror>
                </div>
            </x-ui.field>
        </div>
    </x-ui.card>

    <x-slot:aside>
        <x-ui.card title="Logo">
            <x-ui.dropzone wire:model="form.logo" :preview="$logoPreview" hint="Square PNG, JPG or WebP · max 1 MB" optional />
        </x-ui.card>
    </x-slot:aside>
</x-ui.form-page>
