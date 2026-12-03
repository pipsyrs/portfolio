{{-- Livewire paginator: {{ $items->links('components.ui.pagination') }} --}}
@if ($paginator->hasPages() || $paginator->total() > 0)
    <nav class="flex items-center justify-between gap-4 border-t border-line px-6 py-3" aria-label="Pagination">
        <p class="text-caption">Showing {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}</p>
        @if ($paginator->hasPages())
            <div class="flex items-center gap-1">
                <x-ui.button variant="secondary" size="sm" square icon="chevron-left" aria-label="Previous page"
                    wire:click="previousPage('{{ $paginator->getPageName() }}')" :disabled="$paginator->onFirstPage()" />
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-2 text-fg-muted">…</span>
                    @else
                        @foreach ($element as $page => $url)
                            <button type="button" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                                @class(['btn btn-sm min-w-8 px-2', 'btn-primary' => $page == $paginator->currentPage(), 'btn-ghost' => $page != $paginator->currentPage()])
                                @if ($page == $paginator->currentPage()) aria-current="page" @endif>{{ $page }}</button>
                        @endforeach
                    @endif
                @endforeach
                <x-ui.button variant="secondary" size="sm" square icon="chevron-right" aria-label="Next page"
                    wire:click="nextPage('{{ $paginator->getPageName() }}')" :disabled="! $paginator->hasMorePages()" />
            </div>
        @endif
    </nav>
@endif
