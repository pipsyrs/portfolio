<aside x-data class="sidebar sticky top-0 z-40 flex h-screen w-[260px] shrink-0 flex-col border-r border-line bg-surface transition-[width] duration-200 ease-out"
    :class="$store.sidebar.collapsed ? 'is-collapsed !w-[72px]' : '!w-[260px]'" aria-label="Sidebar">
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-line px-[18px]">
        @include('partials.logo')
        <span class="sidebar-label truncate text-[15px] font-semibold" x-show="!$store.sidebar.collapsed">Portfolio Admin</span>
    </div>

    <nav class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-4" aria-label="Main">
        <ul class="space-y-1">
            @foreach (\App\Support\Navigation::items() as $item)
                @isset($item['children'])
                    <li class="nav-group" x-data="{ open: $persist(false).as('nav-master-open') }"
                        @if (request()->routeIs('master.*')) x-init="open = true" @endif>
                        <button type="button" class="nav-item nav-group-toggle w-full"
                            :aria-expanded="open && !$store.sidebar.collapsed" aria-controls="nav-master"
                            :title="$store.sidebar.collapsed ? @js($item['label']) : null"
                            x-on:click="if ($store.sidebar.collapsed) { $store.sidebar.collapsed = false; open = true } else { open = !open }">
                            <x-icon :name="$item['icon']" />
                            <span class="sidebar-label flex-1 text-left" x-show="!$store.sidebar.collapsed">{{ $item['label'] }}</span>
                            <x-icon name="chevron-down" :size="16" class="sidebar-label transition-transform duration-200"
                                x-show="!$store.sidebar.collapsed" x-bind:class="open && 'rotate-180'" />
                        </button>
                        <ul id="nav-master" class="mt-1 space-y-1" x-show="open && !$store.sidebar.collapsed" x-collapse x-cloak>
                            @foreach ($item['children'] as $child)
                                <li>
                                    <a href="{{ route($child['route']) }}" wire:navigate wire:current="is-active" class="nav-item nav-sub">
                                        {{ $child['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li>
                        <a href="{{ route($item['route']) }}" wire:navigate
                            @if ($item['exact'] ?? false) wire:current.exact="is-active" @else wire:current="is-active" @endif
                            class="nav-item" :title="$store.sidebar.collapsed ? @js($item['label']) : null">
                            <x-icon :name="$item['icon']" />
                            <span class="sidebar-label" x-show="!$store.sidebar.collapsed">{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endisset
            @endforeach
        </ul>
    </nav>

    <div class="shrink-0 space-y-1 border-t border-line px-3 py-3">
        <a href="{{ route('landing.home') }}" target="_blank" rel="noopener noreferrer" class="nav-item text-[13px]"
            :title="$store.sidebar.collapsed ? 'View live site' : null">
            <x-icon name="external-link" :size="18" />
            <span class="sidebar-label" x-show="!$store.sidebar.collapsed">View live site</span>
        </a>
        <button type="button" class="nav-item w-full text-[13px]" x-on:click="$store.sidebar.toggle()"
            :aria-label="$store.sidebar.collapsed ? 'Expand sidebar' : 'Collapse sidebar'">
            <x-icon name="panel-close" :size="18" x-show="!$store.sidebar.collapsed" />
            <x-icon name="panel-open" :size="18" x-show="$store.sidebar.collapsed" x-cloak />
            <span class="sidebar-label" x-show="!$store.sidebar.collapsed">Collapse</span>
        </button>
    </div>
</aside>
