{{-- options: list of ['id' => int, 'label' => string, 'color' => ?string]; bind with wire:model --}}
@props(['label' => null, 'hint' => null, 'optional' => false, 'options' => [], 'placeholder' => 'Select…'])
@php
    $model = $attributes->wire('model')->value();
    $id = 'f-'.Str::slug($model ?: Str::random(6));
@endphp
<x-ui.field :label="$label" :for="$id" :error="$model" :hint="$hint" :optional="$optional" :class="$attributes->get('class')">
    <div x-data="multiselect(@js($options))" x-modelable="selected" {{ $attributes->whereStartsWith('wire:model') }}
        class="relative" x-on:click.outside="open = false" x-on:keydown.escape.stop="open = false">
        <div class="control flex h-auto min-h-10 cursor-text flex-wrap items-center gap-1.5 py-1.5"
            x-on:click="open = true; $nextTick(() => $refs.q.focus())">
            <template x-for="id in selected" :key="id">
                <span class="chip">
                    <span class="size-2 rounded-full" x-show="color(id)" :style="`background:${color(id)}`"></span>
                    <span x-text="label(id)"></span>
                    <button type="button" class="-mr-1 grid size-4 place-items-center rounded text-fg-muted hover:text-fg"
                        x-on:click.stop="toggle(id)" :aria-label="`Remove ${label(id)}`"><x-icon name="x" :size="12" /></button>
                </span>
            </template>
            <input id="{{ $id }}" x-ref="q" x-model="query" type="text" autocomplete="off" role="combobox"
                :aria-expanded="open" aria-controls="{{ $id }}-list"
                class="h-7 min-w-20 flex-1 bg-transparent px-1 outline-none placeholder:text-fg-muted"
                :placeholder="selected.length ? '' : @js($placeholder)" x-on:focus="open = true"
                x-on:keydown.backspace="query === '' && selected.length && toggle(selected[selected.length - 1])"
                x-on:keydown.enter.prevent="filtered[0] && toggle(filtered[0].id)">
        </div>
        <ul id="{{ $id }}-list" role="listbox" aria-multiselectable="true" x-show="open" x-cloak
            x-transition.opacity.duration.150ms
            class="menu absolute inset-x-0 top-full z-30 mt-1 max-h-60 overflow-y-auto">
            <template x-for="o in filtered" :key="o.id">
                <li role="option" :aria-selected="isSelected(o.id)">
                    <button type="button" class="menu-item" x-on:click="toggle(o.id)">
                        <input type="checkbox" class="checkbox pointer-events-none" tabindex="-1" :checked="isSelected(o.id)">
                        <span class="size-2.5 rounded-full" x-show="o.color" :style="`background:${o.color}`"></span>
                        <span x-text="o.label"></span>
                    </button>
                </li>
            </template>
            <li x-show="filtered.length === 0" class="px-3 py-2 text-caption">No matches</li>
        </ul>
    </div>
</x-ui.field>
