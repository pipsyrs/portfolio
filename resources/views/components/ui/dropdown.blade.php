@props(['align' => 'bottom-end', 'width' => 'w-56'])
<div x-data="{ open: false }" class="relative" x-on:keydown.escape.stop="open = false; $refs.trigger.focus()">
    <div x-ref="trigger" x-on:click="open = !open">{{ $trigger }}</div>
    <div x-show="open" x-cloak x-anchor.{{ $align }}.offset.8="$refs.trigger" x-on:click.outside="open = false"
        x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100" x-transition:leave-end="opacity-0"
        {{ $attributes->merge(['class' => "menu z-40 $width"]) }} role="menu" x-on:click="if ($event.target.closest('[role=menuitem]')) open = false">
        {{ $slot }}
    </div>
</div>
