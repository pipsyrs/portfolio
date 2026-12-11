<?php

namespace App\Livewire\Account;

use App\Livewire\Concerns\StagesFiles;
use App\Support\Totp;
use App\Support\Uploads;
use App\Support\UserAgent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Account Setting')]
class Index extends Component
{
    use StagesFiles, WithFileUploads;

    private const SETUP_KEY = 'account.two_factor_setup';

    public string $name = '';

    public string $email = '';

    public $avatar = null;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $settingUpTwoFactor = false;

    public string $two_factor_code = '';

    public bool $confirmingDisableTwoFactor = false;

    public bool $confirmingDeleteAccount = false;

    public string $confirm_password = '';

    public function mount(): void
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->settingUpTwoFactor = session()->has(self::SETUP_KEY) && ! $user->hasTwoFactor();
    }

    public function updatedAvatar(): void
    {
        $this->validateOnly('avatar', ['avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
    }

    public function saveAccount(): void
    {
        $user = Auth::user();
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        // One transaction: a replaced or removed avatar is deleted only once the account is saved.
        DB::transaction(function () use ($user) {
            $user->avatar_path = Uploads::sync($user->avatar_path, $this->avatar, $this->removesFile('avatar'), fn ($file) => Uploads::image($file, 'avatars', 256));
            $user->save();
        });

        $this->resetFiles();
        $this->dispatch('toast', message: 'Account updated');
    }

    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ]);

        $user = Auth::user();
        $user->update(['password' => $this->password]);
        $this->logoutOtherSessions();
        session()->put('password_hash_web', $user->getAuthPassword());

        $this->reset('current_password', 'password', 'password_confirmation');
        $this->dispatch('toast', message: 'Password changed. Other sessions were signed out.');
    }

    public function startTwoFactor(): void
    {
        session()->put(self::SETUP_KEY, Totp::generateSecret());
        $this->reset('two_factor_code');
        $this->settingUpTwoFactor = true;
    }

    public function cancelTwoFactor(): void
    {
        session()->forget(self::SETUP_KEY);
        $this->reset('two_factor_code', 'settingUpTwoFactor');
        $this->resetValidation('two_factor_code');
    }

    public function confirmTwoFactor(): void
    {
        $this->validate(['two_factor_code' => ['required', 'string', 'max:10']]);
        $secret = session(self::SETUP_KEY);

        if (! $secret || ! Totp::verify($secret, $this->two_factor_code)) {
            $this->addError('two_factor_code', 'The code is invalid. Check your authenticator app and try again.');

            return;
        }

        Auth::user()->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $this->cancelTwoFactor();
        $this->dispatch('toast', message: 'Two-factor authentication enabled');
    }

    public function disableTwoFactor(): void
    {
        $this->validate(['confirm_password' => ['required', 'current_password:web']]);

        Auth::user()->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        $this->reset('confirm_password', 'confirmingDisableTwoFactor');
        $this->dispatch('toast', message: 'Two-factor authentication disabled');
    }

    public function revokeSession(string $id): void
    {
        abort_if($id === session()->getId(), 422);
        DB::table(config('session.table'))->where('user_id', Auth::id())->where('id', $id)->delete();
        $this->dispatch('toast', message: 'Session signed out');
    }

    public function revokeOtherSessions(): void
    {
        $this->logoutOtherSessions();
        $this->dispatch('toast', message: 'Other sessions signed out');
    }

    public function deleteAccount(): void
    {
        $this->validate(['confirm_password' => ['required', 'current_password:web']]);

        $user = Auth::user();
        Auth::guard('web')->logout();
        Uploads::delete($user->avatar_path);
        DB::table(config('session.table'))->where('user_id', $user->id)->delete();
        $user->delete();

        session()->invalidate();
        session()->regenerateToken();
        $this->redirectRoute('login');
    }

    protected function fileFields(): array
    {
        return ['avatar' => ['model' => 'avatar', 'stored' => Auth::user()->avatar_path]];
    }

    private function logoutOtherSessions(): void
    {
        DB::table(config('session.table'))
            ->where('user_id', Auth::id())
            ->where('id', '!=', session()->getId())
            ->delete();
    }

    public function render()
    {
        $user = Auth::user();
        $secret = $this->settingUpTwoFactor ? session(self::SETUP_KEY) : null;

        $sessions = config('session.driver') === 'database'
            ? DB::table(config('session.table'))->where('user_id', $user->id)->orderByDesc('last_activity')->get()
                ->map(fn ($s) => (object) [
                    'id' => $s->id,
                    'ip' => $s->ip_address,
                    'agent' => UserAgent::parse($s->user_agent),
                    'lastActive' => Carbon::createFromTimestamp($s->last_activity),
                    'current' => $s->id === session()->getId(),
                ])
            : collect();

        return view('livewire.account.index', [
            'user' => $user,
            'files' => $this->fileStates(),
            'twoFactorSecret' => $secret,
            'twoFactorUri' => $secret ? Totp::uri($secret, $user->email, config('app.name')) : null,
            'sessions' => $sessions,
        ]);
    }
}
