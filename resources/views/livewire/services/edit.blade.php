<x-ui.form-page :$record :$entity :$heading :$indexRoute back="Services" description="What you offer, shown in the Services section of your site.">
    <x-ui.card title="Service details">
        <div class="space-y-5">
            <x-ui.input label="Title" wire:model="form.title" placeholder="e.g. Product Engineering" />
            <x-ui.textarea label="Short description" wire:model="form.short_description" :max="160" rows="2" placeholder="One or two lines shown on the card" />
            <x-ui.rich-editor label="Detailed description" wire:model="form.description" placeholder="Shown under the short description on the card" optional />
            <x-ui.translations prefix="form.translations">
                <x-ui.input label="Title" wire:model="form.translations.title" optional />
                <x-ui.textarea label="Short description" wire:model="form.translations.short_description" :max="160" rows="2" optional />
                <x-ui.rich-editor label="Detailed description" wire:model="form.translations.description" optional />
            </x-ui.translations>
        </div>
    </x-ui.card>

    <x-slot:aside>
        <x-ui.card title="Visibility">
            <div class="space-y-5">
                <x-ui.toggle label="Active" description="Show on the site" wire:model="form.is_active" />
                <div class="border-t border-line pt-5">
                    <x-ui.input type="number" label="Display order" wire:model="form.sort_order" min="0" max="999" />
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Icon">
            <x-ui.icon-picker wire:model="form.icon" :icons="$icons" label="Card icon" />
        </x-ui.card>
    </x-slot:aside>
</x-ui.form-page>
