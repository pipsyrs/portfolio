<div class="space-y-6">
    <x-ui.page-header title="Account Setting" description="Manage your sign-in details and security." />

    <x-ui.card title="Account info" description="Your name and email for signing in.">
        <form wire:submit="saveAccount" class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2" novalidate>
            <x-ui.dropzone label="Avatar" wire:model="avatar" shape="circle" :preview="$avatarPreview" hint="Square JPG, PNG or WebP · max 2 MB" class="md:col-span-2" />
            <x-ui.input label="Name" wire:model="name" autocomplete="name" />
            <x-ui.input type="email" label="Email" wire:model="email" icon="mail" autocomplete="email" />
            <div class="flex justify-end md:col-span-2"><x-ui.button type="submit" loading="saveAccount">Save account</x-ui.button></div>
        </form>
    </x-ui.card>

    <x-ui.card title="Change password" description="Use at least 10 characters with upper and lower case letters and a number.">
        <form wire:submit="updatePassword" class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2" novalidate
            x-data="{
                get score() {
                    const p = $wire.password || ''
                    return [p.length >= 10, /[a-z]/.test(p) && /[A-Z]/.test(p), /\d/.test(p), /[^A-Za-z0-9]/.test(p) || p.length >= 14]
                        .filter(Boolean).length
                },
                get label() { return ['Too weak', 'Weak', 'Fair', 'Good', 'Strong'][this.score] },
            }">
            <x-ui.input type="password" label="Current password" wire:model="current_password" autocomplete="current-password" class="md:col-span-2 md:max-w-[calc(50%-12px)]" />
            <div>
                <x-ui.input type="password" label="New password" wire:model="password" autocomplete="new-password" />
                <div class="mt-2" x-show="$wire.password" x-cloak>
                    <div class="flex gap-1" aria-hidden="true">
                        <template x-for="i in 4" :key="i">
                            <span class="h-1 flex-1 rounded-full transition-colors"
                                :class="i <= score ? (score <= 1 ? 'bg-danger' : score === 2 ? 'bg-warning' : 'bg-success') : 'bg-surface-muted'"></span>
                        </template>
                    </div>
                    <p class="mt-1 text-caption" aria-live="polite">Strength: <span x-text="label"></span></p>
                </div>
            </div>
            <x-ui.input type="password" label="Confirm new password" wire:model="password_confirmation" autocomplete="new-password" />
            <div class="flex justify-end md:col-span-2"><x-ui.button type="submit" loading="updatePassword">Update password</x-ui.button></div>
        </form>
    </x-ui.card>

    <x-ui.card title="Two-factor authentication" description="Require a code from an authenticator app when signing in.">
        <div class="flex items-start justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="icon-circle size-10 {{ $user->hasTwoFactor() ? 'bg-success-soft text-success' : 'bg-surface-muted text-fg-secondary' }}"><x-icon name="shield" /></span>
                <div>
                    <p class="font-medium">{{ $user->hasTwoFactor() ? 'Enabled' : 'Disabled' }}</p>
                    <p class="text-caption">{{ $user->hasTwoFactor() ? 'Enabled '.$user->two_factor_confirmed_at->diffForHumans() : 'Add an extra layer of security to your account.' }}</p>
                </div>
            </div>
            <input type="checkbox" role="switch" class="toggle mt-2" aria-label="Two-factor authentication"
                @checked($user->hasTwoFactor() || $settingUpTwoFactor)
                wire:click.prevent="{{ $user->hasTwoFactor() ? '$set(\'confirmingDisableTwoFactor\', true)' : ($settingUpTwoFactor ? 'cancelTwoFactor' : 'startTwoFactor') }}">
        </div>

        @if ($twoFactorSecret)
            <div class="mt-6 rounded-card border border-line bg-surface-muted p-5">
                <ol class="list-decimal space-y-4 pl-5">
                    <li>
                        <p class="text-label">Add this key to your authenticator app (Google Authenticator, 1Password, Authy…)</p>
                        <p class="mt-2 select-all break-all rounded-control border border-line bg-surface px-3 py-2 font-mono text-[13px] tracking-wider">{{ trim(chunk_split($twoFactorSecret, 4, ' ')) }}</p>
                        <p class="mt-1 text-caption">Type: time-based · 6 digits · 30 seconds</p>
                    </li>
                    <li>
                        <form wire:submit="confirmTwoFactor" class="flex flex-wrap items-start gap-2" novalidate>
                            <x-ui.input label="Enter the 6-digit code" wire:model="two_factor_code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="w-48" placeholder="123456" />
                            <div class="flex gap-2 pt-6">
                                <x-ui.button type="submit" loading="confirmTwoFactor">Confirm</x-ui.button>
                                <x-ui.button variant="ghost" wire:click="cancelTwoFactor">Cancel</x-ui.button>
                            </div>
                        </form>
                    </li>
                </ol>
            </div>
        @endif
    </x-ui.card>

    <x-ui.card title="Active sessions" description="Devices currently signed in to your account." flush>
        @if ($sessions->count() > 1)
            <x-slot:actions>
                <x-ui.button variant="secondary" size="sm" wire:click="revokeOtherSessions" loading="revokeOtherSessions">Log out other sessions</x-ui.button>
            </x-slot:actions>
        @endif
        <ul class="divide-y divide-line">
            @forelse ($sessions as $session)
                <li wire:key="session-{{ $loop->index }}" class="flex items-center gap-4 px-6 py-4">
                    <span class="icon-circle size-10 bg-surface-muted text-fg-secondary"><x-icon :name="$session->agent['mobile'] ? 'smartphone' : 'monitor'" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $session->agent['browser'] }} on {{ $session->agent['platform'] }}
                            @if ($session->current)<x-ui.badge tone="success" dot class="ml-2">This device</x-ui.badge>@endif
                        </p>
                        <p class="text-caption">{{ $session->ip ?? 'Unknown IP' }} · {{ $session->current ? 'Active now' : 'Last active '.$session->lastActive->diffForHumans() }}</p>
                    </div>
                    @unless ($session->current)
                        <x-ui.button variant="ghost" size="sm" wire:click="revokeSession(@js($session->id))">Log out</x-ui.button>
                    @endunless
                </li>
            @empty
                <li class="px-6 py-4 text-caption">Session tracking requires the database session driver.</li>
            @endforelse
        </ul>
    </x-ui.card>

    <section class="rounded-card border border-danger bg-surface p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-section-title text-danger">Danger zone</h2>
                <p class="mt-1 text-fg-secondary">Permanently delete your account. You will lose access to this dashboard; portfolio content is kept.</p>
            </div>
            <x-ui.button variant="danger-outline" icon="trash" wire:click="$set('confirmingDeleteAccount', true)">Delete account</x-ui.button>
        </div>
    </section>

    <x-ui.modal model="confirmingDisableTwoFactor" title="Disable two-factor authentication?" description="Confirm your password to continue.">
        <form id="disable-2fa" wire:submit="disableTwoFactor" novalidate>
            <x-ui.input type="password" label="Password" wire:model="confirm_password" autocomplete="current-password" />
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="open = false">Cancel</x-ui.button>
            <x-ui.button variant="danger" type="submit" form="disable-2fa" loading="disableTwoFactor">Disable</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal model="confirmingDeleteAccount" title="Delete your account?" description="This cannot be undone. Enter your password to confirm.">
        <form id="delete-account" wire:submit="deleteAccount" novalidate>
            <x-ui.input type="password" label="Password" wire:model="confirm_password" autocomplete="current-password" />
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="open = false">Cancel</x-ui.button>
            <x-ui.button variant="danger" type="submit" form="delete-account" loading="deleteAccount">Delete account</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
