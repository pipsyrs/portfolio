{{-- Livewire file upload. preview: image URL (temporary or stored); fileName: shown for non-image files. --}}
@props([
    'label' => null, 'hint' => null, 'accept' => 'image/png,image/jpeg,image/webp', 'preview' => null,
    'fileName' => null, 'remove' => null, 'shape' => 'rect', 'multiple' => false, 'optional' => false,
])
@php
    $model = $attributes->wire('model')->value();
    $id = 'f-'.Str::slug($model);
    $errorKey = $errors->has($model) ? $model : ($errors->has($model.'.*') ? collect($errors->keys())->first(fn ($k) => Str::is($model.'.*', $k)) : null);
@endphp
<x-ui.field :label="$label" :for="$id" :error="$errorKey ?? $model" :optional="$optional" :class="$attributes->get('class')">
    <div x-data="{ drag: false, uploading: false, progress: 0 }"
        x-on:livewire-upload-start="uploading = true; progress = 0"
        x-on:livewire-upload-finish="uploading = false"
        x-on:livewire-upload-cancel="uploading = false"
        x-on:livewire-upload-error="uploading = false"
        x-on:livewire-upload-progress="progress = $event.detail.progress"
        class="{{ $shape === 'circle' ? 'flex items-center gap-4' : '' }}">

        @if ($shape === 'circle')
            <div class="thumb size-20 rounded-full">
                @if ($preview)<img src="{{ $preview }}" alt="" width="80" height="80">@else<x-icon name="user" :size="28" />@endif
            </div>
        @elseif ($preview)
            <div class="thumb mb-3 aspect-video w-full"><img src="{{ $preview }}" alt="" loading="lazy"></div>
        @endif

        <div class="relative flex-1 rounded-control border border-dashed px-4 py-5 text-center transition-colors {{ $errorKey ? 'border-danger' : 'border-line' }}"
            :class="drag ? 'border-accent bg-accent-soft' : 'hover:bg-surface-muted'">
            <input id="{{ $id }}" type="file" accept="{{ $accept }}" wire:model="{{ $model }}" @if ($multiple) multiple @endif
                class="absolute inset-0 cursor-pointer opacity-0"
                x-on:dragenter="drag = true" x-on:dragleave="drag = false" x-on:drop="drag = false"
                aria-describedby="{{ $id }}-hint">
            <div class="pointer-events-none flex flex-col items-center gap-2">
                <span class="icon-circle size-10 bg-surface-muted text-fg-secondary"><x-icon name="upload" /></span>
                <p class="text-label"><span class="text-accent">Click to upload</span> or drag and drop</p>
                <p id="{{ $id }}-hint" class="text-caption">{{ $hint }}</p>
            </div>
            <div x-show="uploading" x-cloak class="absolute inset-x-4 bottom-2 h-1 overflow-hidden rounded-full bg-surface-muted">
                <div class="h-full bg-accent transition-[width]" :style="`width:${progress}%`"></div>
            </div>
        </div>
    </div>

    @if ($fileName || ($preview && $remove))
        <div class="mt-2 flex items-center justify-between gap-2 rounded-control border border-line px-3 py-2">
            <span class="flex min-w-0 items-center gap-2 text-label">
                <x-icon name="{{ $fileName ? 'file-text' : 'image' }}" :size="16" class="text-fg-secondary" />
                <span class="truncate">{{ $fileName ?? 'Current image' }}</span>
            </span>
            @if ($remove)
                <x-ui.button variant="ghost" size="sm" square icon="trash" wire:click="{{ $remove }}" aria-label="Remove file" />
            @endif
        </div>
    @endif
</x-ui.field>
