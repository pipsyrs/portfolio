{{-- Layout of every create/edit page (App\Livewire\RecordPage): header with actions, main column and side column. --}}
@props(['record', 'entity', 'heading', 'indexRoute', 'back', 'description', 'deleteMessage' => 'It will be removed from your site. This action cannot be undone.'])
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <a href="{{ route($indexRoute) }}" wire:navigate class="mb-2 inline-flex items-center gap-1 text-label text-fg-secondary hover:text-fg">
                <x-icon name="arrow-left" :size="16" />{{ $back }}
            </a>
            <h1 class="truncate text-page-title">{{ $heading }}</h1>
            <p class="mt-1 text-fg-secondary">{{ $record?->updated_at ? 'Last updated '.$record->updated_at->diffForHumans() : $description }}</p>
        </div>
        <div class="flex items-center gap-2">
            @if ($record)
                <x-ui.button variant="ghost" icon="trash" class="!text-danger" wire:click="$set('confirmingDelete', true)">Delete</x-ui.button>
            @endif
            <x-ui.button variant="secondary" :href="route($indexRoute)" wire:navigate>Cancel</x-ui.button>
            <x-ui.button wire:click="save" loading="save" icon="check">Save {{ Str::lower($entity) }}</x-ui.button>
        </div>
    </div>

    <form wire:submit="save" class="grid grid-cols-1 gap-6 lg:grid-cols-12" novalidate>
        <div class="space-y-6 lg:col-span-8">{{ $slot }}</div>
        <div class="space-y-6 lg:col-span-4">{{ $aside }}</div>
    </form>

    @if ($record)
        <x-ui.confirm :title="'Delete this '.Str::lower($entity).'?'" :message="$deleteMessage" />
    @endif
</div>
