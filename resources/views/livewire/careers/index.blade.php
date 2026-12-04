<div>
    <x-ui.page-header title="Careers" description="Your work history, shown on the Career section of the site.">
        <x-ui.button icon="plus" :href="route('careers.create')" wire:navigate>Add Career</x-ui.button>
    </x-ui.page-header>

    <x-ui.card flush>
        @if (! $hasAny)
            <x-ui.empty-state icon="briefcase" title="No careers yet" text="Add the roles you’ve held so visitors can follow your journey.">
                <x-ui.button icon="plus" :href="route('careers.create')" wire:navigate>Add Career</x-ui.button>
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
                                        <x-ui.button variant="ghost" size="sm" square icon="pencil" :href="route('careers.edit', $career)" wire:navigate aria-label="Edit {{ $career->position }}" />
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

    <x-ui.confirm title="Delete this career?" message="It will be removed from your site. This action cannot be undone." />
</div>
