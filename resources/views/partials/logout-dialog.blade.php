<div x-data="{ open: false }" x-on:open-logout.window="open = true" x-show="open" x-cloak x-on:keydown.escape.window="open = false"
    class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="alertdialog" aria-modal="true" aria-labelledby="logout-title">
    <div x-show="open" x-transition.opacity.duration.200ms class="absolute inset-0 bg-[var(--overlay)]" x-on:click="open = false"></div>
    <form method="POST" action="{{ route('logout') }}" x-show="open" x-trap.noscroll="open"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        class="relative w-full max-w-md rounded-panel border border-line bg-surface p-6 shadow-[var(--shadow-lg)]">
        @csrf
        <div class="flex gap-4">
            <span class="icon-circle size-10 bg-danger-soft text-danger"><x-icon name="logout" /></span>
            <div>
                <h2 id="logout-title" class="text-section-title">Log out of your account?</h2>
                <p class="mt-1 text-fg-secondary">You’ll need to sign in again to manage your portfolio.</p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <x-ui.button variant="secondary" x-on:click="open = false">Cancel</x-ui.button>
            <x-ui.button variant="danger" type="submit">Log out</x-ui.button>
        </div>
    </form>
</div>
