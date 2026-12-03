<div>
    <x-ui.page-header title="Services" description="What you offer, shown in the Services section of your site.">
        <x-ui.button icon="plus" wire:click="create" loading="create">Add Service</x-ui.button>
    </x-ui.page-header>

    @if ($services->isEmpty())
        <x-ui.card flush>
            <x-ui.empty-state icon="layers" title="No services yet" text="Describe what you offer so visitors know how you can help.">
                <x-ui.button icon="plus" wire:click="create">Add Service</x-ui.button>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($services as $service)
                <article wire:key="service-{{ $service->id }}" class="card flex flex-col p-6 {{ $service->is_active ? '' : 'opacity-70' }}">
                    <div class="flex items-start justify-between gap-4">
                        <span class="icon-circle size-11 bg-accent-soft text-accent"><x-icon :name="$service->icon" /></span>
                        <x-ui.dropdown width="w-44">
                            <x-slot:trigger>
                                <x-ui.button variant="ghost" size="sm" square icon="more" aria-label="Actions for {{ $service->title }}" />
                            </x-slot:trigger>
                            <button type="button" role="menuitem" class="menu-item" wire:click="edit({{ $service->id }})"><x-icon name="pencil" :size="16" />Edit</button>
                            <button type="button" role="menuitem" class="menu-item menu-item-danger" wire:click="confirmDelete({{ $service->id }})"><x-icon name="trash" :size="16" />Delete</button>
                        </x-ui.dropdown>
                    </div>
                    <h2 class="mt-4 text-[16px] font-semibold leading-6">{{ $service->title }}</h2>
                    <p class="mt-1 flex-1 text-fg-secondary">{{ $service->short_description }}</p>
                    <div class="mt-6 flex items-center justify-between border-t border-line pt-4">
                        <span class="text-caption">Order #{{ $service->sort_order }}</span>
                        <label class="flex cursor-pointer items-center gap-2 text-label">
                            <span class="{{ $service->is_active ? 'text-success' : 'text-fg-secondary' }}">{{ $service->is_active ? 'Active' : 'Inactive' }}</span>
                            <input type="checkbox" role="switch" class="toggle" @checked($service->is_active)
                                wire:click="toggleActive({{ $service->id }})" aria-label="Show {{ $service->title }} on site">
                        </label>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <x-ui.modal model="showForm" :title="$form->isNew() ? 'Add service' : 'Edit service'" width="max-w-xl">
        <form id="service-form" wire:submit="save" class="space-y-5">
            <x-ui.input label="Title" wire:model="form.title" placeholder="e.g. Product Engineering" />
            <x-ui.icon-picker wire:model="form.icon" :icons="$icons" />
            <x-ui.textarea label="Short description" wire:model="form.short_description" :max="160" rows="2" placeholder="One or two lines shown on the card" />
            <x-ui.textarea label="Detailed description" wire:model="form.description" :max="3000" rows="4" optional />
            <div class="grid grid-cols-2 items-end gap-4">
                <x-ui.input type="number" label="Display order" wire:model="form.sort_order" min="0" max="999" />
                <div class="pb-2"><x-ui.toggle label="Active" description="Show on the site" wire:model="form.is_active" /></div>
            </div>
            <x-ui.translations prefix="form.translations">
                <x-ui.input label="Title" wire:model="form.translations.title" optional />
                <x-ui.textarea label="Short description" wire:model="form.translations.short_description" :max="160" rows="2" optional />
                <x-ui.textarea label="Detailed description" wire:model="form.translations.description" :max="3000" rows="4" optional />
            </x-ui.translations>
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="open = false">Cancel</x-ui.button>
            <x-ui.button type="submit" form="service-form" loading="save">Save service</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.confirm title="Delete this service?" message="It will be removed from your site. This action cannot be undone." />
</div>
