{{-- Markdown textarea with a small formatting toolbar and a server-rendered (sanitised) preview. --}}
@props(['label' => 'Description', 'preview' => '', 'hint' => 'Markdown supported. HTML is removed for safety.'])
@php $model = $attributes->wire('model')->value(); @endphp
<x-ui.field :label="$label" for="md-{{ Str::slug($model) }}" :error="$model" :hint="$hint">
    <div x-data="{
            tab: 'write',
            apply(before, after = '', placeholder = 'text') {
                const t = $refs.md, s = t.selectionStart, e = t.selectionEnd
                const picked = t.value.slice(s, e) || placeholder
                t.setRangeText(before + picked + after, s, e, 'end')
                t.dispatchEvent(new Event('input', { bubbles: true }))
                t.focus()
                t.setSelectionRange(s + before.length, s + before.length + picked.length)
            },
        }" class="control h-auto overflow-hidden p-0 focus-within:border-accent focus-within:shadow-[0_0_0_3px_var(--accent-soft)]">
        <div class="flex items-center justify-between gap-2 border-b border-line bg-surface-muted px-2 py-1.5">
            <div class="flex items-center gap-0.5" x-show="tab === 'write'">
                @foreach ([['heading', 'Heading', "## ", '', 'Heading'], ['bold', 'Bold', '**', '**', 'bold'], ['italic', 'Italic', '_', '_', 'italic'], ['list', 'Bulleted list', '- ', '', 'List item'], ['link', 'Link', '[', '](https://)', 'link text']] as [$icon, $name, $before, $after, $ph])
                    <button type="button" class="grid size-8 place-items-center rounded-[6px] text-fg-secondary hover:bg-surface hover:text-fg"
                        x-on:click="apply(@js($before), @js($after), @js($ph))" aria-label="{{ $name }}" title="{{ $name }}"><x-icon :name="$icon" :size="16" /></button>
                @endforeach
            </div>
            <div class="ml-auto flex rounded-[6px] bg-surface p-0.5 text-[13px] font-medium" role="tablist">
                <button type="button" role="tab" class="rounded px-2.5 py-1" :class="tab === 'write' ? 'bg-surface-muted text-fg' : 'text-fg-secondary'" :aria-selected="tab === 'write'" x-on:click="tab = 'write'">Write</button>
                <button type="button" role="tab" class="rounded px-2.5 py-1" :class="tab === 'preview' ? 'bg-surface-muted text-fg' : 'text-fg-secondary'" :aria-selected="tab === 'preview'" x-on:click="tab = 'preview'; $wire.$refresh()">Preview</button>
            </div>
        </div>
        <textarea id="md-{{ Str::slug($model) }}" x-ref="md" x-show="tab === 'write'" rows="12" maxlength="20000"
            {{ $attributes->whereStartsWith('wire:model') }}
            class="block w-full resize-y bg-transparent px-3 py-2.5 font-mono text-[13px] leading-5 outline-none placeholder:text-fg-muted"
            placeholder="Describe the problem, your approach and the results…"></textarea>
        <div x-show="tab === 'preview'" x-cloak class="prose-sm min-h-[264px] px-4 py-3" wire:loading.class="opacity-50">
            @if (trim(strip_tags($preview)) === '')
                <p class="text-fg-muted">Nothing to preview yet.</p>
            @else
                {!! $preview !!}
            @endif
        </div>
    </div>
</x-ui.field>
