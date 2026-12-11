<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Support\Recaptcha;
use App\Support\Totp;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Sign in')]
class Login extends Component
{
    /** Failed attempts per account and IP, per minute. */
    private const MAX_ATTEMPTS = 5;

    /** Failed attempts per IP across all accounts, per 15 minutes (credential stuffing). */
    private const MAX_IP_ATTEMPTS = 20;

    private const IP_DECAY = 900;

    private const PENDING_KEY = 'login.two_factor';

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public string $code = '';

    public bool $needsCode = false;

    public function mount(): void
    {
        $this->needsCode = session()->has(self::PENDING_KEY);
    }

    /** $recaptchaToken: reCAPTCHA v3 token for the "login" action, made in the browser on submit. */
    public function login(mixed $recaptchaToken = ''): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $this->ensureNotThrottled();

        if (! Recaptcha::passes($recaptchaToken, 'login', request()->ip())) {
            $this->failedAttempt();
            throw ValidationException::withMessages(['email' => 'The security check failed. Reload the page and try again.']);
        }

        $user = User::query()->where('email', $this->email)->first();
        // Hash even for unknown emails, so response time does not reveal which accounts exist.
        $valid = Hash::check($this->password, $user?->password ?? self::dummyHash());
        if (! $user || ! $valid) {
            $this->failedAttempt();
            $this->reset('password');
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        if ($user->hasTwoFactor()) {
            session()->put(self::PENDING_KEY, ['id' => $user->id, 'remember' => $this->remember]);
            $this->reset('password');
            $this->needsCode = true;

            return;
        }

        $this->completeLogin($user, $this->remember);
    }

    public function verifyCode(): void
    {
        $this->validate(['code' => ['required', 'string', 'max:10']]);
        $this->ensureNotThrottled();

        $pending = session()->get(self::PENDING_KEY);
        $user = $pending ? User::query()->find($pending['id']) : null;
        if (! $user || ! $user->hasTwoFactor()) {
            $this->cancelCode();

            return;
        }

        if (! Totp::verify($user->two_factor_secret, $this->code)) {
            $this->failedAttempt();
            $this->reset('code');
            throw ValidationException::withMessages(['code' => 'The authentication code is invalid.']);
        }

        session()->forget(self::PENDING_KEY);
        $this->completeLogin($user, (bool) $pending['remember']);
    }

    public function cancelCode(): void
    {
        session()->forget(self::PENDING_KEY);
        $this->reset('code', 'needsCode');
    }

    private function completeLogin(User $user, bool $remember): void
    {
        Auth::login($user, $remember);
        RateLimiter::clear($this->throttleKey());
        RateLimiter::clear('login|'.Str::lower($user->email).'|'.request()->ip());
        session()->regenerate();

        $this->redirectIntended(route('dashboard', absolute: false), navigate: true);
    }

    private static function dummyHash(): string
    {
        static $hash;

        return $hash ??= Hash::make(Str::random(32));
    }

    private function failedAttempt(): void
    {
        RateLimiter::hit($this->throttleKey(), 60);
        RateLimiter::hit($this->ipThrottleKey(), self::IP_DECAY);
    }

    private function ensureNotThrottled(): void
    {
        $limited = array_filter([
            $this->throttleKey() => self::MAX_ATTEMPTS,
            $this->ipThrottleKey() => self::MAX_IP_ATTEMPTS,
        ], fn ($max, $key) => RateLimiter::tooManyAttempts($key, $max), ARRAY_FILTER_USE_BOTH);
        if (! $limited) {
            return;
        }

        $seconds = max(array_map(RateLimiter::availableIn(...), array_keys($limited)));
        throw ValidationException::withMessages([
            $this->needsCode ? 'code' : 'email' => "Too many attempts. Try again in {$seconds} seconds.",
        ]);
    }

    private function throttleKey(): string
    {
        $identity = $this->needsCode ? 'user:'.(session(self::PENDING_KEY)['id'] ?? '') : Str::lower($this->email);

        return 'login|'.$identity.'|'.request()->ip();
    }

    private function ipThrottleKey(): string
    {
        return 'login-ip|'.request()->ip();
    }

    public function render()
    {
        return view('livewire.auth.login', ['recaptchaKey' => Recaptcha::siteKey()]);
    }
}
