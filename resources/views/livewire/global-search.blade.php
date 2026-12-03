<div class="relative hidden md:block" x-data="{ open: false }" x-on:click.outside="open = false"
    x-on:keydown.escape="open = false; $refs.input.blur()"
    x-on:keydown.window.slash="if (! ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName) && ! document.activeElement.isContentEditable) { $event.preventDefault(); $refs.input.focus() }">
    <div class="control-group w-72">
        <x-icon name="search" :size="18" />
        <input x-ref="input" type="search" wire:model.live.debounce.250ms="query" x-on:focus="open = true" x-on:input="open = true"
            class="control h-9 bg-surface-muted pr-9" placeholder="Search…" aria-label="Search the dashboard" autocomplete="off"
            role="combobox" aria-controls="global-search-results" :aria-expanded="open && $wire.query.length >= 2">
        <kbd class="pointer-events-none absolute right-2 rounded border border-line bg-surface px-1.5 text-[11px] text-fg-muted">/</kbd>
    </div>

    <div id="global-search-results" x-show="open && $wire.query.length >= 2" x-cloak x-transition.opacity.duration.150ms
        class="menu absolute right-0 top-full z-40 mt-2 max-h-96 w-96 overflow-y-auto" role="listbox">
        @php($lastGroup = null)
        @forelse ($results as $result)
            @if ($result['group'] !== $lastGroup)
                <p class="px-3 pb-1 pt-3 text-[11px] font-medium uppercase tracking-wide text-fg-muted">{{ $result['group'] }}</p>
                @php($lastGroup = $result['group'])
            @endif
            <a href="{{ $result['url'] }}" wire:navigate class="menu-item h-auto py-2" role="option" x-on:click="open = false">
                <x-icon :name="$result['icon']" :size="16" />
                <span class="min-w-0">
                    <span class="block truncate">{{ $result['label'] }}</span>
                    <span class="block truncate text-caption">{{ $result['caption'] }}</span>
                </span>
            </a>
        @empty
            <p class="px-3 py-6 text-center text-caption" wire:loading.remove>No results for “{{ $query }}”</p>
        @endforelse
        <p class="px-3 py-2 text-caption" wire:loading>Searching…</p>
    </div>
</div>
