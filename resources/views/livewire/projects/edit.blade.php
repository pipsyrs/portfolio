<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('projects.index') }}" wire:navigate class="mb-2 inline-flex items-center gap-1 text-label text-fg-secondary hover:text-fg">
                <x-icon name="arrow-left" :size="16" />Projects
            </a>
            <h1 class="text-page-title">{{ $project ? $project->title : 'New project' }}</h1>
            <p class="mt-1 text-fg-secondary">{{ $project ? 'Last updated '.$project->updated_at->diffForHumans() : 'Fill in the details, then save as draft or publish.' }}</p>
        </div>
        <div class="flex items-center gap-2">
            @if ($project)
                <x-ui.button variant="ghost" icon="trash" class="!text-danger" wire:click="$set('confirmingDelete', true)">Delete</x-ui.button>
            @endif
            <x-ui.button variant="secondary" :href="route('projects.index')" wire:navigate>Cancel</x-ui.button>
            <x-ui.button wire:click="save" loading="save" icon="check">Save project</x-ui.button>
        </div>
    </div>

    <form wire:submit="save" class="grid grid-cols-1 gap-6 lg:grid-cols-12" novalidate>
        <div class="space-y-6 lg:col-span-8">
            <x-ui.card title="Project details">
                <div class="space-y-5">
                    <x-ui.input label="Title" wire:model.live.debounce.400ms="form.title" placeholder="e.g. IRAMURA B2B Marketplace" />
                    <x-ui.input label="Slug" wire:model.blur="form.slug" icon="link" hint="Used in the URL: /projects/{{ $form->slug ?: 'your-slug' }}" />
                    <x-ui.textarea label="Short summary" wire:model="form.summary" :max="200" rows="2" placeholder="One sentence about the impact" optional />
                    <x-ui.markdown-editor wire:model="form.description" :preview="$descriptionHtml" />
                    <x-ui.translations prefix="form.translations">
                        <x-ui.input label="Title" wire:model="form.translations.title" optional />
                        <x-ui.textarea label="Short summary" wire:model="form.translations.summary" :max="200" rows="2" optional />
                        <x-ui.input label="Your role" wire:model="form.translations.role" optional />
                        <x-ui.textarea label="Description (Markdown)" wire:model="form.translations.description" :max="20000" rows="8" class="font-mono" optional />
                    </x-ui.translations>
                </div>
            </x-ui.card>

            <x-ui.card title="Gallery" description="Up to {{ \App\Livewire\Forms\ProjectForm::MAX_GALLERY }} images. JPG, PNG or WebP, max 4 MB each.">
                @if ($images->isNotEmpty() || $form->gallery)
                    <ul class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($images as $image)
                            <li wire:key="img-{{ $image->id }}" class="group relative">
                                <div class="thumb aspect-[4/3] w-full"><img src="{{ \App\Support\Uploads::url($image->path) }}" alt="Gallery image {{ $loop->iteration }}" loading="lazy"></div>
                                <button type="button" wire:click="removeImage({{ $image->id }})" class="absolute right-2 top-2 grid size-7 place-items-center rounded-full bg-surface text-fg shadow-sm opacity-0 transition-opacity group-hover:opacity-100 focus:opacity-100" aria-label="Remove image {{ $loop->iteration }}"><x-icon name="x" :size="14" /></button>
                            </li>
                        @endforeach
                        @foreach ($form->gallery as $i => $upload)
                            <li wire:key="up-{{ $i }}" class="group relative">
                                <div class="thumb aspect-[4/3] w-full">@if ($upload->isPreviewable())<img src="{{ $upload->temporaryUrl() }}" alt="New image {{ $i + 1 }}">@endif</div>
                                <x-ui.badge tone="accent" class="absolute bottom-2 left-2">New</x-ui.badge>
                                <button type="button" wire:click="removeUpload({{ $i }})" class="absolute right-2 top-2 grid size-7 place-items-center rounded-full bg-surface text-fg shadow-sm" aria-label="Remove new image {{ $i + 1 }}"><x-icon name="x" :size="14" /></button>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <x-ui.dropzone wire:model="form.gallery" multiple hint="Select several images at once" />
            </x-ui.card>
        </div>

        <div class="space-y-6 lg:col-span-4">
            <x-ui.card title="Status & publish">
                <div class="space-y-5">
                    <x-ui.select label="Status" wire:model="form.status" :options="$statusOptions" />
                    @if ($project?->published_at)
                        <p class="text-caption">Published {{ $project->published_at->format('M j, Y') }}</p>
                    @endif
                    <div class="border-t border-line pt-5">
                        <x-ui.toggle label="Featured project" description="Highlight it at the top of Selected Works" wire:model="form.is_featured" />
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Thumbnail">
                <x-ui.dropzone wire:model="form.thumbnail" :preview="$thumbnailPreview" :remove="$thumbnailPreview ? 'removeThumbnail' : null" hint="JPG, PNG or WebP · max 2 MB · 16:9 works best" />
            </x-ui.card>

            <x-ui.card title="Details">
                <div class="space-y-5">
                    <x-ui.select label="Category" wire:model="form.category" :options="$categoryOptions" />
                    <x-ui.input label="Your role" wire:model="form.role" icon="user" placeholder="e.g. Full-stack Developer" optional />
                    <x-ui.input label="Client" wire:model="form.client" icon="building" placeholder="e.g. PT. Angkasa Raya" optional />
                    <x-ui.input type="number" label="Year" wire:model="form.year" icon="calendar" min="1990" max="{{ now()->year + 1 }}" placeholder="{{ now()->year }}" optional />
                    <x-ui.multiselect label="Tech stack" wire:model="form.tech_stack_ids" :options="$techOptions" placeholder="Add tech stack" />
                    <x-ui.multiselect label="Infra & tools" wire:model="form.infra_tool_ids" :options="$infraOptions" placeholder="Add infra & tools" />
                </div>
            </x-ui.card>

            <x-ui.card title="Links">
                <div class="space-y-5">
                    <x-ui.input type="url" label="Live URL" wire:model="form.live_url" icon="globe" placeholder="https://" optional />
                    <x-ui.input type="url" label="Repository URL" wire:model="form.repository_url" icon="github" placeholder="https://github.com/…" optional />
                </div>
            </x-ui.card>
        </div>
    </form>

    @if ($project)
        <x-ui.confirm title="Delete this project?" message="The project, its thumbnail and gallery will be removed permanently." />
    @endif
</div>
