<div class="w-full max-w-[400px]">
    <div class="mb-8 flex flex-col items-center text-center">
        @include('partials.logo')
        <h1 class="mt-4 text-page-title">Portfolio Admin</h1>
        <p class="mt-1 text-fg-secondary">{{ $needsCode ? 'Enter the 6-digit code from your authenticator app.' : 'Sign in to manage your portfolio.' }}</p>
    </div>

    <div class="card p-8">
        @if (! $needsCode)
            {{-- The reCAPTCHA v3 token is made on submit and passed to login(). --}}
            <form class="space-y-5" novalidate x-data="{
                    busy: false,
                    key: @js($recaptchaKey),
                    async submit() {
                        if (this.busy) return
                        this.busy = true
                        try { await this.$wire.login(await window.recaptcha.token(this.key, 'login')) } finally { this.busy = false }
                    },
                }" x-init="window.recaptcha.preload(key)" x-on:submit.prevent="submit()">
                <x-ui.input type="email" label="Email" wire:model="email" icon="mail" autocomplete="username" autofocus placeholder="you@example.com" />
                <x-ui.input type="password" label="Password" wire:model="password" icon="lock" autocomplete="current-password" placeholder="••••••••••" />
                <x-ui.checkbox label="Remember me" wire:model="remember" />
                <x-ui.button type="submit" class="w-full" loading="login" x-bind:disabled="busy">Sign in</x-ui.button>
                @if ($recaptchaKey)
                    <p class="text-center text-caption">Protected by reCAPTCHA · Google
                        <a href="https://policies.google.com/privacy" target="_blank" rel="noopener" class="underline">Privacy</a> &amp;
                        <a href="https://policies.google.com/terms" target="_blank" rel="noopener" class="underline">Terms</a></p>
                @endif
            </form>
        @else
            <form wire:submit="verifyCode" class="space-y-5" novalidate>
                <x-ui.input label="Authentication code" wire:model="code" icon="shield" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus placeholder="123456" />
                <x-ui.button type="submit" class="w-full" loading="verifyCode">Verify</x-ui.button>
                <x-ui.button variant="ghost" class="w-full" wire:click="cancelCode">Use a different account</x-ui.button>
            </form>
        @endif
    </div>
</div>
