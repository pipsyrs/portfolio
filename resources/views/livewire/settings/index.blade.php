<div>
    <x-ui.page-header title="Settings" description="Site-wide configuration for your portfolio." />

    <div class="mb-6 flex gap-6 border-b border-line" role="tablist" aria-label="Settings sections">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" class="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}"
                aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    <form wire:submit="save" novalidate>
        <div role="tabpanel" id="panel-{{ $tab }}" aria-labelledby="tab-{{ $tab }}" class="max-w-3xl">
            @if ($tab === 'general')
                <x-ui.card title="General" description="Your site’s identity.">
                    <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                        <x-ui.input label="Site name" wire:model="site_name" />
                        <x-ui.select label="Default language" wire:model="default_language" :options="$languages" />
                        <x-ui.input label="Tagline" wire:model="tagline" class="md:col-span-2" placeholder="Web apps built to scale." optional />
                        <x-ui.translations id="tr-general" class="md:col-span-2">
                            <x-ui.input label="Tagline" wire:model="translations.tagline" optional />
                        </x-ui.translations>
                        <x-ui.dropzone label="Logo" wire:model="logo" :preview="$previews['logo']" :remove="$previews['logo'] ? 'removeUpload(\'logo\')' : null" hint="Square PNG, JPG or WebP · max 1 MB" optional />
                        <x-ui.dropzone label="Favicon" wire:model="favicon" accept="image/png" :preview="$previews['favicon']" :remove="$previews['favicon'] ? 'removeUpload(\'favicon\')' : null" hint="PNG · up to 512×512 · max 512 KB" optional />
                    </div>
                </x-ui.card>
            @elseif ($tab === 'seo')
                <x-ui.card title="SEO" description="How your site appears in search results and when shared.">
                    <div class="space-y-5">
                        <x-ui.input label="Meta title" wire:model.live.debounce.300ms="meta_title" maxlength="60" hint="{{ mb_strlen($meta_title) }}/60 · shown as the search result title" />
                        <x-ui.textarea label="Meta description" wire:model.live.debounce.300ms="meta_description" :max="160" rows="3" />
                        <x-ui.translations id="tr-seo">
                            <x-ui.input label="Meta title" wire:model="translations.meta_title" maxlength="60" optional />
                            <x-ui.textarea label="Meta description" wire:model="translations.meta_description" :max="160" rows="3" optional />
                        </x-ui.translations>
                        <div class="rounded-card border border-line p-4">
                            <p class="text-caption">Search preview</p>
                            <p class="mt-2 truncate text-[16px] leading-6 text-accent">{{ $meta_title ?: $site_name }}</p>
                            <p class="truncate text-caption !text-success">{{ route('landing.home') }}</p>
                            <p class="mt-1 line-clamp-2 text-fg-secondary">{{ $meta_description ?: 'Add a meta description to control this snippet.' }}</p>
                        </div>
                        <x-ui.dropzone label="Open Graph image" wire:model="og_image" :preview="$previews['og_image']" :remove="$previews['og_image'] ? 'removeUpload(\'og_image\')' : null" hint="1200×630 recommended · max 2 MB" optional />
                    </div>
                </x-ui.card>
            @elseif ($tab === 'appearance')
                <x-ui.card title="Appearance" description="Default theme and brand accent for the dashboard.">
                    <div class="space-y-6">
                        <fieldset>
                            <legend class="field-label">Theme</legend>
                            <div class="grid grid-cols-3 gap-3">
                                @foreach (['light' => ['Light', 'sun'], 'dark' => ['Dark', 'moon'], 'system' => ['System', 'monitor']] as $value => [$label, $icon])
                                    <label class="cursor-pointer">
                                        <input type="radio" wire:model="theme" value="{{ $value }}" class="peer sr-only">
                                        <span class="flex items-center gap-3 rounded-control border border-line p-3 transition-colors hover:bg-surface-muted peer-checked:border-accent peer-checked:bg-accent-soft peer-checked:text-accent peer-focus-visible:ring-2 peer-focus-visible:ring-accent">
                                            <x-icon :name="$icon" /><span class="font-medium">{{ $label }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <x-ui.field label="Accent color" for="accent" error="accent_color" hint="Used for primary buttons, links, focus rings and the active menu.">
                            <div class="flex flex-wrap items-center gap-2">
                                @foreach ($accentPresets as $preset)
                                    <button type="button" wire:click="$set('accent_color', '{{ $preset }}')" title="{{ $preset }}" aria-label="Use {{ $preset }}"
                                        class="size-8 rounded-full border-2 transition-transform hover:scale-110 {{ strcasecmp($accent_color, $preset) === 0 ? 'border-fg' : 'border-transparent' }}"
                                        style="background: {{ $preset }}"></button>
                                @endforeach
                                <span class="mx-2 h-6 w-px bg-line"></span>
                                <input type="color" wire:model.live="accent_color" class="h-10 w-12 cursor-pointer rounded-control border border-line bg-surface p-1" aria-label="Custom accent color">
                                <input id="accent" type="text" wire:model.live.debounce.300ms="accent_color" maxlength="7" class="control w-28 font-mono" @error('accent_color') aria-invalid="true" @enderror>
                            </div>
                        </x-ui.field>
                    </div>
                </x-ui.card>
            @elseif ($tab === 'email')
                <x-ui.card title="Email" description="SMTP server used by the contact form on your landing page. Messages are delivered once the host and recipient are set.">
                    <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                        <x-ui.input type="email" label="Recipient email" wire:model="contact_email" icon="mail" class="md:col-span-2" hint="Messages from the contact form are delivered here." />
                        <x-ui.input label="SMTP host" wire:model="mail_host" icon="server" placeholder="smtp.example.com" />
                        <div class="grid grid-cols-2 gap-4">
                            <x-ui.input type="number" label="Port" wire:model="mail_port" min="1" max="65535" />
                            <x-ui.select label="Encryption" wire:model="mail_encryption" :options="$encryptions" />
                        </div>
                        <x-ui.input label="Username" wire:model="mail_username" autocomplete="off" optional />
                        <x-ui.input type="password" label="Password" wire:model="mail_password" autocomplete="new-password" optional
                            placeholder="{{ $hasMailPassword ? '•••••••• (saved)' : '' }}"
                            hint="{{ $hasMailPassword ? 'Stored encrypted. Leave empty to keep it.' : 'Stored encrypted.' }}" />
                        <x-ui.input type="email" label="Sender email" wire:model="mail_from_address" placeholder="no-reply@example.com" class="md:col-span-2" optional
                            hint="Address of the SMTP account. Leave empty when the username is an email. Messages show the visitor’s name as sender, and replying goes straight to the visitor’s email." />
                    </div>
                    <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-line pt-5">
                        <x-ui.badge dot :tone="$mailReady ? 'success' : 'warning'">{{ $mailReady ? 'Contact form can deliver messages' : 'Not configured: contact form messages can’t be delivered' }}</x-ui.badge>
                        <x-ui.button type="button" variant="secondary" wire:click="sendTestEmail" loading="sendTestEmail">Save & send test email</x-ui.button>
                        @if ($hasMailPassword)
                            <x-ui.button type="button" variant="ghost" wire:click="removeMailPassword" wire:confirm="Remove the saved SMTP password?">Remove password</x-ui.button>
                        @endif
                    </div>
                </x-ui.card>
            @else
                <x-ui.card title="Integrations" description="Connect analytics.">
                    <div class="space-y-5">
                        <x-ui.input label="Google Analytics ID" wire:model="ga_id" icon="chart" placeholder="G-XXXXXXXXXX" optional />
                    </div>
                </x-ui.card>
            @endif

            <div class="mt-6 flex justify-end gap-2">
                <x-ui.button type="submit" loading="save">Save settings</x-ui.button>
            </div>
        </div>
    </form>
</div>
