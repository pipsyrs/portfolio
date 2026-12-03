{{-- Global file viewer: $dispatch('view-file', { url, title }) opens a file (PDF or image) without leaving the page. --}}
<div x-data="{ file: null, get pdf() { return this.file && /\.pdf$/i.test(new URL(this.file.url, location.href).pathname) } }"
    x-on:view-file.window="file = $event.detail" x-on:keydown.escape.window="file && (file = null)"
    x-show="file" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="file-viewer-title">
    <div x-show="file" x-transition.opacity.duration.200ms class="absolute inset-0 bg-[var(--overlay)]" x-on:click="file = null"></div>
    <div x-show="file" x-trap.noscroll="file"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
        class="relative flex max-h-[calc(100vh-32px)] w-full max-w-5xl flex-col overflow-hidden rounded-panel border border-line bg-surface shadow-[var(--shadow-lg)]">
        <div class="flex items-center gap-3 border-b border-line px-5 py-3">
            <x-icon name="file-text" :size="18" class="text-accent" />
            <h2 id="file-viewer-title" class="min-w-0 flex-1 truncate font-medium" x-text="file?.title"></h2>
            <a :href="file?.url" download class="btn btn-secondary btn-sm"><x-icon name="download" :size="16" />Download</a>
            <x-ui.button variant="ghost" size="sm" square icon="x" x-on:click="file = null" aria-label="Close" />
        </div>
        <template x-if="file">
            <div class="grid min-h-0 flex-1 place-items-center overflow-auto bg-surface-muted">
                <template x-if="pdf"><iframe :src="file.url" :title="file.title" class="h-[78vh] w-full border-0 bg-white"></iframe></template>
                <template x-if="! pdf"><img :src="file.url" :alt="file.title" class="max-h-[78vh] max-w-full object-contain"></template>
            </div>
        </template>
    </div>
</div>
