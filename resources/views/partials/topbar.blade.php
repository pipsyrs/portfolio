@php
    $crumbs = \App\Support\Navigation::breadcrumb(request()->route()?->getName());
    $user = auth()->user();
@endphp
<header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-6 border-b border-line bg-surface px-8">
    <div class="min-w-0">
        <nav aria-label="Breadcrumb">
            <ol class="flex items-center gap-1 text-caption">
                <li>Portfolio Admin</li>
                @foreach ($crumbs as $crumb)
                    <li class="flex items-center gap-1" @if ($loop->last) aria-current="page" @endif>
                        <x-icon name="chevron-right" :size="12" class="text-fg-muted" />{{ $crumb }}
                    </li>
                @endforeach
            </ol>
        </nav>
        <p class="truncate text-[15px] font-semibold leading-5">{{ last($crumbs) ?: ($title ?? 'Dashboard') }}</p>
    </div>

    <div class="flex items-center gap-2">
        <livewire:global-search />

        <x-ui.button variant="ghost" square x-data x-on:click="$store.theme.toggle()"
            x-bind:aria-label="$store.theme.dark ? 'Switch to light mode' : 'Switch to dark mode'" aria-label="Toggle theme">
            <x-icon name="moon" x-show="!$store.theme.dark" />
            <x-icon name="sun" x-show="$store.theme.dark" x-cloak />
        </x-ui.button>

        <x-ui.dropdown width="w-80">
            <x-slot:trigger>
                <x-ui.button variant="ghost" square aria-label="Notifications" class="relative">
                    <x-icon name="bell" />
                    @if ($recentActivities->isNotEmpty() && $recentActivities->first()->created_at->gt(now()->subDay()))
                        <span class="absolute right-2.5 top-2.5 size-2 rounded-full border-2 border-surface bg-danger"></span>
                    @endif
                </x-ui.button>
            </x-slot:trigger>
            <div class="px-3 pb-2 pt-2 text-label">Notifications</div>
            @forelse ($recentActivities as $activity)
                <div class="flex gap-3 rounded-control px-3 py-2">
                    <span class="icon-circle size-8 bg-surface-muted text-fg-secondary"><x-icon :name="$activity->icon()" :size="16" /></span>
                    <div class="min-w-0">
                        <p class="text-[13px] leading-[18px]">{{ $activity->verb() }} {{ $activity->subjectName() }} <span class="font-medium">“{{ $activity->subject_label }}”</span></p>
                        <p class="text-caption">{{ $activity->created_at->diffForHumans() }}</p>
                    </div>
                </div>
            @empty
                <p class="px-3 py-4 text-caption">You’re all caught up.</p>
            @endforelse
        </x-ui.dropdown>

        <div class="mx-1 h-6 w-px bg-line" aria-hidden="true"></div>

        <x-ui.dropdown width="w-64">
            <x-slot:trigger>
                <button type="button" class="flex items-center gap-3 rounded-control py-1 pl-1 pr-2 hover:bg-surface-muted" aria-haspopup="menu">
                    <x-ui.avatar :src="$user->avatar_path ? Storage::disk('public')->url($user->avatar_path) : null" :name="$user->name" :size="32" />
                    <span class="hidden text-left lg:block">
                        <span class="block text-label">{{ $user->name }}</span>
                        <span class="block text-caption">{{ $user->role }}</span>
                    </span>
                    <x-icon name="chevron-down" :size="16" class="hidden text-fg-muted lg:block" />
                </button>
            </x-slot:trigger>
            <div class="border-b border-line px-3 pb-3 pt-2">
                <p class="truncate text-label">{{ $user->name }}</p>
                <p class="truncate text-caption">{{ $user->email }}</p>
            </div>
            <div class="py-1">
                <a href="{{ route('account') }}" wire:navigate class="menu-item" role="menuitem"><x-icon name="user" :size="18" />Account Setting</a>
            </div>
            <div class="border-t border-line pt-1">
                <button type="button" class="menu-item menu-item-danger" role="menuitem" x-on:click="$dispatch('open-logout')">
                    <x-icon name="logout" :size="18" />Logout
                </button>
            </div>
        </x-ui.dropdown>
    </div>
</header>
