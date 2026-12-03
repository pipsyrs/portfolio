<?php

namespace App\Livewire\Auth;

use App\Models\User;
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
    private const MAX_ATTEMPTS = 5;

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

    public function login(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $this->ensureNotThrottled();

        $user = User::query()->where('email', $this->email)->first();
        if (! $user || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($this->throttleKey(), 60);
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
            RateLimiter::hit($this->throttleKey(), 60);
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
        session()->regenerate();

        $this->redirectIntended(route('dashboard', absolute: false), navigate: true);
    }

    private function ensureNotThrottled(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());
        throw ValidationException::withMessages([
            $this->needsCode ? 'code' : 'email' => "Too many attempts. Try again in {$seconds} seconds.",
        ]);
    }

    private function throttleKey(): string
    {
        $identity = $this->needsCode ? 'user:'.(session(self::PENDING_KEY)['id'] ?? '') : Str::lower($this->email);

        return 'login|'.$identity.'|'.request()->ip();
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
