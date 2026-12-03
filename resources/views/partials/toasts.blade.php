<div x-data class="pointer-events-none fixed right-4 top-4 z-[70] flex w-full max-w-sm flex-col gap-2" aria-live="polite" role="status">
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-x-4" x-transition:enter-end="opacity-100 translate-x-0"
            class="pointer-events-auto flex items-start gap-3 rounded-card border border-line bg-surface p-4 shadow-[var(--shadow-lg)]">
            <span class="mt-px" :class="{ 'text-success': toast.type === 'success', 'text-danger': toast.type === 'error', 'text-accent': toast.type === 'info' }">
                <template x-if="toast.type === 'error'"><x-icon name="alert-circle" /></template>
                <template x-if="toast.type !== 'error'"><x-icon name="check-circle" /></template>
            </span>
            <p class="flex-1 text-label" x-text="toast.message"></p>
            <button type="button" class="text-fg-muted hover:text-fg" x-on:click="$store.toasts.dismiss(toast.id)" aria-label="Dismiss"><x-icon name="x" :size="16" /></button>
        </div>
    </template>
    @if (session('toast'))
        <div x-init="$store.toasts.push(@js(session('toast')))"></div>
    @endif
</div>
