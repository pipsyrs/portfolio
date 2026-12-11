{{-- Livewire file upload. file: state from StagesFiles::fileStates() (preview, name, pending, removed); changes apply on save. --}}
@props([
    'label' => null, 'hint' => null, 'accept' => 'image/png,image/jpeg,image/webp', 'file' => null,
    'shape' => 'rect', 'multiple' => false, 'optional' => false, 'disabled' => false,
])
@php
    $model = $attributes->wire('model')->value();
    $id = 'f-'.Str::slug($model);
    $errorKey = $errors->has($model) ? $model : ($errors->has($model.'.*') ? collect($errors->keys())->first(fn ($k) => Str::is($model.'.*', $k)) : null);
    $preview = $file['preview'] ?? null;
    $field = $file['field'] ?? null;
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

        <div @class([
                'relative flex-1 rounded-control border border-dashed px-4 py-5 text-center transition-colors',
                'border-danger' => $errorKey, 'border-line' => ! $errorKey,
                'cursor-not-allowed opacity-60' => $disabled,
            ])
            @unless ($disabled) :class="drag ? 'border-accent bg-accent-soft' : 'hover:bg-surface-muted'" @endunless>
            <input id="{{ $id }}" type="file" accept="{{ $accept }}" wire:model="{{ $model }}" @if ($multiple) multiple @endif
                @disabled($disabled) x-bind:disabled="uploading || {{ $disabled ? 'true' : 'false' }}"
                @class(['absolute inset-0 opacity-0', 'cursor-pointer' => ! $disabled, 'cursor-not-allowed' => $disabled])
                x-on:dragenter="drag = true" x-on:dragleave="drag = false" x-on:drop="drag = false"
                aria-describedby="{{ $id }}-hint">
            <div class="pointer-events-none flex flex-col items-center gap-2">
                <span class="icon-circle size-10 bg-surface-muted text-fg-secondary"><x-icon :name="$disabled ? 'lock' : 'upload'" /></span>
                @unless ($disabled)
                    <p class="text-label"><span class="text-accent">Click to upload</span> or drag and drop</p>
                @endunless
                <p id="{{ $id }}-hint" class="text-caption">{{ $hint }}</p>
            </div>
            <div x-show="uploading" x-cloak class="absolute inset-x-4 bottom-2 h-1 overflow-hidden rounded-full bg-surface-muted">
                <div class="h-full bg-accent transition-[width]" :style="`width:${progress}%`"></div>
            </div>
        </div>
    </div>

    @if ($field && $file['name'])
        <div @class(['mt-2 flex items-center justify-between gap-2 rounded-control border px-3 py-2', 'border-danger bg-danger-soft' => $file['removed'], 'border-line' => ! $file['removed']])>
            <span class="flex min-w-0 items-center gap-2 text-label">
                <x-icon :name="$file['image'] ? 'image' : 'file-text'" :size="16" class="shrink-0 text-fg-secondary" />
                {{-- The status wraps under the name when the column is narrow. --}}
                <span class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                    <span @class(['max-w-full truncate', 'line-through text-fg-secondary' => $file['removed']])>{{ $file['name'] }}</span>
                    @if ($file['pending'])
                        <x-ui.badge tone="accent" class="shrink-0">New · not saved</x-ui.badge>
                    @elseif ($file['removed'])
                        <x-ui.badge tone="danger" class="shrink-0">Removed on save</x-ui.badge>
                    @elseif ($file['url'] && ! $preview)
                        <a href="{{ $file['url'] }}" target="_blank" rel="noopener" class="shrink-0 text-accent hover:underline"
                            x-on:click.prevent="$dispatch('view-file', {{ Js::from(['url' => $file['url'], 'title' => $file['name']]) }})">View</a>
                    @endif
                </span>
            </span>
            @if ($file['removed'])
                <x-ui.button variant="ghost" size="sm" icon="undo" class="shrink-0" wire:click="restoreFile('{{ $field }}')" wire:loading.attr="disabled">Undo</x-ui.button>
            @else
                <x-ui.button variant="ghost" size="sm" square class="shrink-0" :icon="$file['pending'] ? 'x' : 'trash'" wire:click="removeFile('{{ $field }}')" wire:loading.attr="disabled"
                    :aria-label="$file['pending'] ? 'Discard new file' : 'Remove file'" :title="$file['pending'] ? 'Discard new file' : 'Remove file'" />
            @endif
        </div>
    @endif
</x-ui.field>
