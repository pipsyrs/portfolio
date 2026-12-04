<x-ui.form-page :$record :$entity :$heading :$indexRoute back="Careers" description="A role in the Career timeline on your site.">
    <x-ui.card title="Career details">
        <div class="space-y-5">
            <x-ui.input label="Position" wire:model="form.position" placeholder="e.g. Full-stack Developer" />
            <x-ui.input label="Company" wire:model="form.company" icon="building" placeholder="e.g. LLDIKTI Wilayah IV" />
            <x-ui.rich-editor label="Description" wire:model="form.description" placeholder="What you built and the impact it had" hint="Tip: a bulleted list reads best in the timeline." optional />
            <x-ui.translations prefix="form.translations">
                <x-ui.input label="Position" wire:model="form.translations.position" optional />
                <x-ui.input label="Location" wire:model="form.translations.location" icon="map-pin" optional />
                <x-ui.rich-editor label="Description" wire:model="form.translations.description" optional />
            </x-ui.translations>
        </div>
    </x-ui.card>

    <x-slot:aside>
        <x-ui.card title="Period">
            <div class="space-y-5">
                <x-ui.input type="date" label="Start date" wire:model="form.start_date" />
                <x-ui.input type="date" label="End date" wire:model="form.end_date" x-bind:disabled="$wire.form.is_current" />
                <x-ui.checkbox label="I currently work here" wire:model="form.is_current" />
            </div>
        </x-ui.card>

        <x-ui.card title="Details">
            <div class="space-y-5">
                <x-ui.select label="Employment type" wire:model="form.employment_type" :options="$typeOptions" />
                <x-ui.input label="Location" wire:model="form.location" icon="map-pin" placeholder="Remote" optional />
                <x-ui.multiselect label="Tech stack used" wire:model="form.tech_stack_ids" :options="$techOptions" placeholder="Add tech stack" hint="Managed in Master Data → Tech Stack." />
            </div>
        </x-ui.card>
    </x-slot:aside>
</x-ui.form-page>
