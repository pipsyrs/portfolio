<div>
    <x-ui.page-header title="Projects" description="Case studies shown in the Selected Works section.">
        <x-ui.button icon="plus" :href="route('projects.create')" wire:navigate>Add Project</x-ui.button>
    </x-ui.page-header>

    <x-ui.card flush>
        @if (! $hasAny)
            <x-ui.empty-state icon="folder" title="No projects yet" text="Add your first project to start building your portfolio.">
                <x-ui.button icon="plus" :href="route('projects.create')" wire:navigate>Add Project</x-ui.button>
            </x-ui.empty-state>
        @else
            <div class="flex flex-wrap items-center gap-3 px-6 py-4">
                <x-ui.search wire:model.live.debounce.300ms="search" placeholder="Search title or client" class="flex-1" />
                <select wire:model.live="category" class="control w-44" aria-label="Filter by category">
                    <option value="">All categories</option>
                    @foreach ($categoryOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                <select wire:model.live="status" class="control w-36" aria-label="Filter by status">
                    <option value="">All status</option>
                    @foreach ($statusOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                <div class="flex rounded-control border border-line p-0.5" role="group" aria-label="View">
                    @foreach (['table' => 'list', 'grid' => 'grid'] as $mode => $icon)
                        <button type="button" wire:click="$set('view', '{{ $mode }}')" aria-pressed="{{ $view === $mode ? 'true' : 'false' }}"
                            @class(['grid size-8 place-items-center rounded-[6px] transition-colors', 'bg-accent-soft text-accent' => $view === $mode, 'text-fg-secondary hover:text-fg' => $view !== $mode])
                            aria-label="{{ ucfirst($mode) }} view"><x-icon :name="$icon" :size="18" /></button>
                    @endforeach
                </div>
            </div>

            @if ($projects->isEmpty())
                <div class="border-t border-line">
                    <x-ui.empty-state icon="search" title="No matching projects" text="Try another search or clear the filters.">
                        <x-ui.button variant="secondary" wire:click="clearFilters">Clear filters</x-ui.button>
                    </x-ui.empty-state>
                </div>
            @elseif ($view === 'grid')
                <div class="grid grid-cols-1 gap-6 border-t border-line p-6 md:grid-cols-2 xl:grid-cols-3" wire:loading.delay.class="opacity-50">
                    @foreach ($projects as $project)
                        <a wire:key="pg-{{ $project->id }}" href="{{ route('projects.edit', $project) }}" wire:navigate
                            class="group overflow-hidden rounded-card border border-line transition-colors hover:border-fg-muted">
                            <x-project.thumb :project="$project" size="aspect-video w-full !rounded-none !border-0 !border-b" />
                            <div class="space-y-3 p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <h2 class="font-semibold group-hover:text-accent">{{ $project->title }}</h2>
                                    @if ($project->is_featured)<x-icon name="star" :size="16" class="mt-0.5 fill-warning text-warning" />@endif
                                </div>
                                <div class="flex items-center gap-2"><x-project.status :status="$project->status" /><span class="text-caption">{{ $project->category->label() }}</span></div>
                                <x-tech.chips :items="$project->techStacks" />
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="overflow-x-auto border-t border-line">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Project</th>
                                <th scope="col">Category</th>
                                <th scope="col">Tech stack</th>
                                <th scope="col" class="text-center">Featured</th>
                                <th scope="col">Status</th>
                                <th scope="col">Updated</th>
                                <th scope="col"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="hidden" wire:loading.delay.class.remove="hidden" wire:target="search, category, status, gotoPage, nextPage, previousPage">
                            <x-ui.skeleton-rows :cols="7" />
                        </tbody>
                        <tbody wire:loading.delay.class="hidden" wire:target="search, category, status, gotoPage, nextPage, previousPage">
                            @foreach ($projects as $project)
                                <tr wire:key="pt-{{ $project->id }}" class="cursor-pointer" x-on:click="Livewire.navigate(@js(route('projects.edit', $project)))">
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <x-project.thumb :project="$project" size="h-10 w-14" />
                                            <div class="min-w-0">
                                                <a href="{{ route('projects.edit', $project) }}" wire:navigate x-on:click.stop class="block truncate font-medium hover:text-accent">{{ $project->title }}</a>
                                                <p class="truncate text-caption">{{ $project->client ?: '/'.$project->slug }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap text-fg-secondary">{{ $project->category->label() }}</td>
                                    <td><x-tech.chips :items="$project->techStacks" /></td>
                                    <td class="text-center">
                                        <button type="button" wire:click.stop="toggleFeatured({{ $project->id }})" x-on:click.stop
                                            class="inline-grid size-8 place-items-center rounded-control hover:bg-surface"
                                            aria-pressed="{{ $project->is_featured ? 'true' : 'false' }}" aria-label="Featured">
                                            <x-icon name="star" :size="18" class="{{ $project->is_featured ? 'fill-warning text-warning' : 'text-fg-muted' }}" />
                                        </button>
                                    </td>
                                    <td><x-project.status :status="$project->status" /></td>
                                    <td class="whitespace-nowrap text-fg-secondary">{{ $project->updated_at->format('M j, Y') }}</td>
                                    <td>
                                        <div class="flex justify-end gap-1" x-on:click.stop>
                                            <x-ui.button variant="ghost" size="sm" square icon="pencil" :href="route('projects.edit', $project)" wire:navigate aria-label="Edit {{ $project->title }}" />
                                            <x-ui.button variant="ghost" size="sm" square icon="trash" wire:click="confirmDelete({{ $project->id }})" aria-label="Delete {{ $project->title }}" />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            {{ $projects->links('components.ui.pagination') }}
        @endif
    </x-ui.card>

    <x-ui.confirm title="Delete this project?" message="The project, its thumbnail and gallery will be removed permanently." />
</div>
