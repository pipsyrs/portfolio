{{-- Confirmation dialog bound to a boolean Livewire property; `action` is the Livewire method to run. --}}
@props(['model' => 'confirmingDelete', 'title' => 'Delete this item?', 'message' => 'This action cannot be undone.', 'action' => 'delete', 'confirm' => 'Delete'])
<div x-data="{ open: $wire.entangle('{{ $model }}') }" x-show="open" x-cloak x-on:keydown.escape.window="open && (open = false)"
    class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="alertdialog" aria-modal="true" aria-labelledby="cf-{{ $model }}">
    <div x-show="open" x-transition.opacity.duration.200ms class="absolute inset-0 bg-[var(--overlay)]" x-on:click="open = false"></div>
    <div x-show="open" x-trap.noscroll="open"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0 scale-95"
        class="relative w-full max-w-md rounded-panel border border-line bg-surface p-6 shadow-[var(--shadow-lg)]">
        <div class="flex gap-4">
            <span class="icon-circle size-10 bg-danger-soft text-danger"><x-icon name="alert-triangle" /></span>
            <div>
                <h2 id="cf-{{ $model }}" class="text-section-title">{{ $title }}</h2>
                <p class="mt-1 text-fg-secondary">{{ $message }}</p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <x-ui.button variant="secondary" x-on:click="open = false">Cancel</x-ui.button>
            <x-ui.button variant="danger" wire:click="{{ $action }}" :loading="$action">{{ $confirm }}</x-ui.button>
        </div>
    </div>
</div>
