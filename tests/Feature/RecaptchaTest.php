<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Mail\ContactMessage;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\LandingFieldsSeeder;
use Database\Seeders\PortfolioContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class RecaptchaTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE = ['name' => 'Jane Doe', 'email' => 'jane@example.com', 'message' => 'I would like to build a web app with you.'];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
    }

    /** Google answers with $score for $action. */
    private function fakeGoogle(float $score = 0.9, string $action = 'contact', bool $success = true): void
    {
        config(['services.recaptcha.site_key' => 'site-key', 'services.recaptcha.secret_key' => 'secret-key']);
        Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response(['success' => $success, 'score' => $score, 'action' => $action, 'hostname' => 'localhost'])]);
    }

    private function configureMail(): void
    {
        Setting::put(['contact_email' => 'owner@example.com', 'mail_host' => 'smtp.example.com', 'mail_port' => '587', 'mail_from_address' => 'no-reply@example.com']);
    }

    public function test_it_is_off_without_keys(): void
    {
        $this->seed([PortfolioContentSeeder::class, LandingFieldsSeeder::class]);
        $this->configureMail();

        $this->get('/')->assertOk()->assertDontSee('data-recaptcha', false)->assertDontSee('reCAPTCHA');
        $this->postJson('/contact', self::MESSAGE)->assertOk();
        Http::assertNothingSent();
    }

    public function test_contact_form_requires_a_human_score(): void
    {
        $this->seed([PortfolioContentSeeder::class, LandingFieldsSeeder::class]);
        $this->configureMail();
        $this->fakeGoogle();

        $this->get('/')->assertSee('data-recaptcha="site-key"', false)->assertSee('policies.google.com/privacy', false);

        $this->postJson('/contact', self::MESSAGE)->assertForbidden()->assertJsonPath('errors.form', __('landing.contact.form.captcha'));
        Http::assertNothingSent();

        $this->postJson('/contact', [...self::MESSAGE, 'recaptcha_token' => 'token'])->assertOk();
        Http::assertSent(fn (Request $r) => $r['secret'] === 'secret-key' && $r['response'] === 'token');
        Mail::assertSent(ContactMessage::class);
    }

    public function test_low_scores_wrong_actions_and_google_outages_are_refused(): void
    {
        $this->configureMail();
        foreach ([[0.2, 'contact', true], [0.9, 'login', true], [0.9, 'contact', false]] as $i => [$score, $action, $success]) {
            $this->fakeGoogle($score, $action, $success);
            $this->postJson('/contact', [...self::MESSAGE, 'recaptcha_token' => 'token'], ['REMOTE_ADDR' => "10.0.0.{$i}"])->assertForbidden();
        }

        Http::fake(['*' => Http::response('down', 500)]);
        $this->postJson('/contact', [...self::MESSAGE, 'recaptcha_token' => 'token'], ['REMOTE_ADDR' => '10.0.1.1'])->assertForbidden();
        Mail::assertNothingSent();
    }

    public function test_contact_form_is_rate_limited(): void
    {
        $this->configureMail();
        foreach (range(1, 3) as $_) {
            $this->postJson('/contact', self::MESSAGE)->assertOk();
        }
        $this->postJson('/contact', self::MESSAGE)->assertTooManyRequests();
    }

    public function test_login_requires_a_valid_token(): void
    {
        $user = User::factory()->create(['password' => 'Secret-Password-1']);
        $this->fakeGoogle(action: 'login');

        $this->get(route('login'))->assertSee('policies.google.com/privacy', false);

        Livewire::test(Login::class)->set('email', $user->email)->set('password', 'Secret-Password-1')
            ->call('login')->assertHasErrors('email')
            ->call('login', ['not-a-string'])->assertHasErrors('email');
        $this->assertGuest();

        Livewire::test(Login::class)->set('email', $user->email)->set('password', 'Secret-Password-1')
            ->call('login', 'token')->assertHasNoErrors()->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_is_limited_per_ip_across_accounts(): void
    {
        $user = User::factory()->create(['password' => 'Secret-Password-1']);

        foreach (range(1, 20) as $i) {
            Livewire::test(Login::class)->set('email', "user{$i}@example.com")->set('password', 'wrong')->call('login')->assertHasErrors('email');
        }

        $component = Livewire::test(Login::class)->set('email', $user->email)->set('password', 'Secret-Password-1')->call('login');
        $this->assertStringContainsString('Too many attempts', $component->errors()->first('email'));
        $this->assertGuest();
    }
}
