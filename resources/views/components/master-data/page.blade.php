{{-- Common layout of Master Data pages: header, search, table, pagination, delete dialog. `route` is the list route; forms live at route.create / route.edit. --}}
@props(['title', 'description', 'entity', 'icon', 'items', 'hasAny', 'cols', 'route'])
<div>
    <x-ui.page-header :title="$title" :description="$description">
        <x-ui.button icon="plus" :href="route($route.'.create')" wire:navigate>Add {{ $entity }}</x-ui.button>
    </x-ui.page-header>

    <x-ui.card flush>
        @if (! $hasAny)
            <x-ui.empty-state :icon="$icon" :title="'No '.Str::lower($title).' yet'" :text="'Add '.Str::lower($entity).' entries to reuse them across projects and careers.'">
                <x-ui.button icon="plus" :href="route($route.'.create')" wire:navigate>Add {{ $entity }}</x-ui.button>
            </x-ui.empty-state>
        @else
            <div class="px-6 py-4">
                <x-ui.search wire:model.live.debounce.300ms="search" placeholder="Search by name" />
            </div>
            <div class="overflow-x-auto border-t border-line">
                <table class="table">
                    <thead><tr>{{ $head }}<th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody class="hidden" wire:loading.delay.class.remove="hidden" wire:target="search, gotoPage, nextPage, previousPage">
                        <x-ui.skeleton-rows :cols="$cols" />
                    </tbody>
                    <tbody wire:loading.delay.class="hidden" wire:target="search, gotoPage, nextPage, previousPage">
                        {{ $rows }}
                        @if ($items->isEmpty())
                            <tr><td colspan="{{ $cols }}"><x-ui.empty-state icon="search" title="No matches" text="Try a different name." class="!py-10" /></td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
            {{ $items->links('components.ui.pagination') }}
        @endif
    </x-ui.card>

    <x-ui.confirm :title="'Delete this '.Str::lower($entity).'?'" message="It will also be removed from any project or career that uses it." />
</div>
