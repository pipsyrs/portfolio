<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_with_noindex_and_security_headers(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('noindex, nofollow', false)
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_user_can_log_in(): void
    {
        $user = User::factory()->create(['password' => 'Secret-Password-1']);

        Livewire::test(Login::class)
            ->set('email', $user->email)->set('password', 'Secret-Password-1')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected_and_throttled_after_five_attempts(): void
    {
        $user = User::factory()->create(['password' => 'Secret-Password-1']);
        $component = Livewire::test(Login::class)->set('email', $user->email);

        foreach (range(1, 5) as $_) {
            $component->set('password', 'wrong')->call('login')->assertHasErrors('email');
        }
        $component->set('password', 'Secret-Password-1')->call('login')->assertHasErrors('email');
        $this->assertStringContainsString('Too many attempts', $component->errors()->first('email'));
        $this->assertGuest();
    }

    public function test_two_factor_login_requires_a_valid_code(): void
    {
        $secret = Totp::generateSecret();
        $user = User::factory()->create(['password' => 'Secret-Password-1']);
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();

        $component = Livewire::test(Login::class)
            ->set('email', $user->email)->set('password', 'Secret-Password-1')
            ->call('login')
            ->assertSet('needsCode', true);
        $this->assertGuest();

        $component->set('code', '000000')->call('verifyCode')->assertHasErrors('code');
        $this->assertGuest();

        $component->set('code', Totp::at($secret, intdiv(time(), 30)))->call('verifyCode')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_two_factor_secret_is_encrypted_at_rest(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP'])->save();

        $raw = \DB::table('users')->where('id', $user->id)->value('two_factor_secret');
        $this->assertNotSame('JBSWY3DPEHPK3PXP', $raw);
        $this->assertSame('JBSWY3DPEHPK3PXP', $user->fresh()->two_factor_secret);
    }

    public function test_logout_requires_post_and_signs_out(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('logout'))->assertStatus(405);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_create_admin_command(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Owner')
            ->expectsQuestion('Email', 'owner@example.com')
            ->expectsQuestion('Password', 'Strong-Pass-123')
            ->expectsQuestion('Confirm password', 'Strong-Pass-123')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'owner@example.com', 'role' => 'Administrator']);

        $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Weak')
            ->expectsQuestion('Email', 'weak@example.com')
            ->expectsQuestion('Password', 'short')
            ->assertFailed();
    }
}
