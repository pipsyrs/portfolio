<div>
    <x-ui.page-header title="Careers" description="Your work history, shown on the Career section of the site.">
        <x-ui.button icon="plus" wire:click="create" loading="create">Add Career</x-ui.button>
    </x-ui.page-header>

    <x-ui.card flush>
        @if (! $hasAny)
            <x-ui.empty-state icon="briefcase" title="No careers yet" text="Add the roles you’ve held so visitors can follow your journey.">
                <x-ui.button icon="plus" wire:click="create">Add Career</x-ui.button>
            </x-ui.empty-state>
        @else
            <div class="flex items-center justify-between gap-4 px-6 py-4">
                <x-ui.search wire:model.live.debounce.300ms="search" placeholder="Search company or position" />
            </div>
            <div class="overflow-x-auto border-t border-line">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Position</th>
                            <th scope="col">Type</th>
                            <th scope="col">Period</th>
                            <th scope="col">Location</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="hidden" wire:loading.delay.class.remove="hidden" wire:target="search, gotoPage, nextPage, previousPage">
                        <x-ui.skeleton-rows :cols="5" />
                    </tbody>
                    <tbody wire:loading.delay.class="hidden" wire:target="search, gotoPage, nextPage, previousPage">
                        @forelse ($careers as $career)
                            <tr wire:key="career-{{ $career->id }}">
                                <td>
                                    <div class="flex items-center gap-3">
                                        <x-ui.avatar :name="$career->company" :size="40" rounded="control" class="!bg-surface-muted !text-fg-secondary" />
                                        <div class="min-w-0">
                                            <p class="truncate font-medium">{{ $career->position }}</p>
                                            <p class="truncate text-caption">{{ $career->company }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td><x-ui.badge>{{ $career->employment_type->label() }}</x-ui.badge></td>
                                <td class="whitespace-nowrap">
                                    {{ $career->period() }}
                                    @if ($career->is_current)<x-ui.badge tone="success" dot class="ml-2">Current</x-ui.badge>@endif
                                </td>
                                <td class="text-fg-secondary">{{ $career->location ?: '—' }}</td>
                                <td>
                                    <div class="flex justify-end gap-1">
                                        <x-ui.button variant="ghost" size="sm" square icon="pencil" wire:click="edit({{ $career->id }})" aria-label="Edit {{ $career->position }}" />
                                        <x-ui.button variant="ghost" size="sm" square icon="trash" wire:click="confirmDelete({{ $career->id }})" aria-label="Delete {{ $career->position }}" />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-ui.empty-state icon="search" title="No matching careers" text="Try a different company or position." class="!py-10" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $careers->links('components.ui.pagination') }}
        @endif
    </x-ui.card>

    <x-ui.drawer model="showForm" :title="$form->isNew() ? 'Add career' : 'Edit career'" description="Shown in the Career timeline on your site.">
        <form id="career-form" wire:submit="save" class="space-y-5">
            <x-ui.input label="Company" wire:model="form.company" placeholder="e.g. LLDIKTI Wilayah IV" />
            <x-ui.input label="Position" wire:model="form.position" placeholder="e.g. Full-stack Developer" />
            <div class="grid grid-cols-2 gap-4">
                <x-ui.select label="Employment type" wire:model="form.employment_type" :options="$typeOptions" />
                <x-ui.input label="Location" wire:model="form.location" icon="map-pin" placeholder="Remote" optional />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <x-ui.input type="date" label="Start date" wire:model="form.start_date" />
                <x-ui.input type="date" label="End date" wire:model="form.end_date" x-bind:disabled="$wire.form.is_current" />
            </div>
            <x-ui.checkbox label="I currently work here" wire:model="form.is_current" />
            <x-ui.textarea label="Description" wire:model="form.description" :max="2000" rows="5" placeholder="What you built and the impact it had" optional />
            <x-ui.multiselect label="Tech stack used" wire:model="form.tech_stack_ids" :options="$techOptions" placeholder="Search tech stack" hint="Managed in Master Data → Tech Stack." />
            <x-ui.translations prefix="form.translations">
                <x-ui.input label="Position" wire:model="form.translations.position" optional />
                <x-ui.textarea label="Description" wire:model="form.translations.description" :max="2000" rows="5" hint="One highlight per line." optional />
            </x-ui.translations>
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="open = false">Cancel</x-ui.button>
            <x-ui.button type="submit" form="career-form" loading="save">Save career</x-ui.button>
        </x-slot:footer>
    </x-ui.drawer>

    <x-ui.confirm title="Delete this career?" message="It will be removed from your site. This action cannot be undone." />
</div>
