{{-- One viewer for every file link (data-view-file): images inline, PDFs in a frame. Filled by landing.js. --}}
<dialog data-viewer class="viewer" aria-labelledby="viewer-title">
    <div class="viewer-panel">
        <div class="flex items-center gap-3 border-b border-line px-4 py-3">
            <x-icon name="file-text" :size="18" class="text-accent" />
            <p id="viewer-title" class="min-w-0 flex-1 truncate text-sm font-medium" data-viewer-title></p>
            <a href="#" download class="btn btn-ghost btn-sm" data-viewer-download><x-icon name="download" :size="16" />{{ __('landing.viewer.download') }}</a>
            <form method="dialog">
                <button class="icon-btn" aria-label="{{ __('landing.viewer.close') }}" title="{{ __('landing.viewer.close') }}"><x-icon name="x" :size="18" /></button>
            </form>
        </div>
        <div class="viewer-body" data-viewer-body></div>
    </div>
</dialog>
