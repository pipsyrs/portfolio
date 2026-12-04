{{-- Word-like editor for description fields. Saves sanitised HTML (App\Support\RichText); see resources/js/rich-editor.js. --}}
@props(['label' => 'Description', 'hint' => null, 'placeholder' => '', 'optional' => false, 'compact' => false])
@php
    $model = $attributes->wire('model')->value();
    $id = 'rt-'.Str::slug($model);
    $groups = [
        [['heading', 'H2', 'Heading', 'h2', 2], ['heading', 'H3', 'Subheading', 'h3', 3], ['heading', 'H4', 'Small heading', 'h4', 4]],
        [['bold', 'bold', 'Bold (Ctrl+B)', 'bold'], ['italic', 'italic', 'Italic (Ctrl+I)', 'italic'], ['underline', 'underline', 'Underline (Ctrl+U)', 'underline'],
            ['strike', 'strikethrough', 'Strikethrough', 'strike'], ['code', 'code', 'Inline code', 'code']],
        [['align', 'align-left', 'Align left', 'align:left', 'left'], ['align', 'align-center', 'Align center', 'align:center', 'center'],
            ['align', 'align-right', 'Align right', 'align:right', 'right'], ['align', 'align-justify', 'Justify', 'align:justify', 'justify']],
        [['bulletList', 'list', 'Bulleted list', 'bulletList'], ['orderedList', 'list-ordered', 'Numbered list', 'orderedList'],
            ['blockquote', 'quote', 'Quote', 'blockquote'], ['codeBlock', 'code-block', 'Code block', 'codeBlock'], ['rule', 'minus', 'Divider', null]],
        [['link', 'link', 'Add link', 'link', 'Link URL (https://… or mailto:…)'], ['unlink', 'unlink', 'Remove link', null], ['table', 'table', 'Insert table', 'table']],
        [['clear', 'eraser', 'Clear formatting', null], ['undo', 'undo', 'Undo (Ctrl+Z)', null], ['redo', 'redo', 'Redo (Ctrl+Shift+Z)', null]],
    ];
    $tableActions = [['addRow', '+ Row'], ['addColumn', '+ Column'], ['deleteRow', '− Row'], ['deleteColumn', '− Column'], ['deleteTable', 'Delete table']];
@endphp
<x-ui.field :label="$label" :error="$model" :hint="$hint" :optional="$optional" {{ $attributes->only('class') }}>
    <div x-data="richEditor(@js($model), @js($placeholder), @js($label))"
        class="control rich-editor h-auto overflow-hidden p-0 focus-within:border-accent focus-within:shadow-[0_0_0_3px_var(--accent-soft)]"
        @error($model) aria-invalid="true" @enderror>
        <div role="toolbar" aria-label="{{ $label }} formatting" aria-controls="{{ $id }}" class="rich-toolbar">
            @foreach ($groups as $group)
                <div class="rich-toolbar-group">
                    @foreach ($group as $button)
                        @php
                            [$action, $icon, $title, $state, $arg] = $button + [null, null, null, null, null];
                            $pressed = match (true) {
                                $state === null => null,
                                str_starts_with($state, 'align:') => "state.align === '".Str::after($state, 'align:')."'",
                                default => "!!state.{$state}",
                            };
                            $disabled = match ($action) { 'undo' => '!state.canUndo', 'redo' => '!state.canRedo', 'unlink' => '!state.link', default => 'false' };
                        @endphp
                        <button type="button" class="rich-btn" title="{{ $title }}" aria-label="{{ $title }}"
                            x-on:mousedown.prevent x-on:click="run(@js($action), @js($arg ?? null))"
                            x-bind:disabled="!ready || {{ $disabled }}"
                            @if ($pressed) x-bind:aria-pressed="{{ $pressed }} ? 'true' : 'false'" @endif>
                            @if (str_starts_with($icon, 'H'))<span class="font-mono text-[12px] font-semibold">{{ $icon }}</span>@else<x-icon :name="$icon" :size="16" />@endif
                        </button>
                    @endforeach
                </div>
            @endforeach
            <div class="rich-toolbar-group" x-show="state.table" x-cloak>
                @foreach ($tableActions as [$action, $text])
                    <button type="button" class="rich-btn w-auto px-2 text-[12px] font-medium" x-on:mousedown.prevent x-on:click="run(@js($action))">{{ $text }}</button>
                @endforeach
            </div>
        </div>
        <div wire:ignore>
            <div id="{{ $id }}" x-ref="editor" class="{{ $compact ? 'rich-editor-compact' : '' }}"></div>
        </div>
        <p x-show="!ready" class="px-3 py-2.5 text-fg-muted">Loading editor…</p>
    </div>
</x-ui.field>
