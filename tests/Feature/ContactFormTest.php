<?php

namespace Tests\Feature;

use App\Livewire\Settings\Index as Settings;
use App\Mail\ContactMessage;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\LandingFieldsSeeder;
use Database\Seeders\PortfolioContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private const VALID = ['name' => 'Jane Doe', 'email' => 'jane@example.com', 'subject' => 'New project', 'message' => 'I would like to build a web app with you.'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PortfolioContentSeeder::class, LandingFieldsSeeder::class]);
        Mail::fake();
    }

    private function configureMail(): void
    {
        Setting::put([
            'contact_email' => 'owner@example.com',
            'mail_host' => 'smtp.example.com',
            'mail_port' => '587',
            'mail_from_address' => 'no-reply@example.com',
        ]);
    }

    public function test_form_is_hidden_until_smtp_is_configured(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-contact-form', false)->assertSee('mailto:', false);
        $this->postJson('/contact', self::VALID)->assertNotFound();

        $this->configureMail();
        $this->get('/')->assertOk()->assertSee('data-contact-form', false)->assertSee('name="website"', false);
        $this->get('/id')->assertSee('Kirim pesan');
    }

    public function test_valid_message_is_mailed_to_the_owner_with_reply_to_visitor(): void
    {
        $this->configureMail();

        $this->postJson('/contact', self::VALID)->assertOk()->assertJson(['message' => __('landing.contact.form.sent')]);

        Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail) => $mail->hasTo('owner@example.com')
            && $mail->hasReplyTo('jane@example.com')
            && $mail->from[0]['address'] === 'no-reply@example.com'
            && $mail->topic === 'New project');
    }

    public function test_invalid_input_returns_translated_field_errors(): void
    {
        $this->configureMail();

        $this->postJson('/contact', ['name' => '', 'email' => 'nope', 'message' => 'short', 'locale' => 'id'])
            ->assertStatus(422)
            ->assertJsonPath('errors.email', 'Masukkan alamat email yang valid.')
            ->assertJsonStructure(['errors' => ['name', 'email', 'message']]);
        Mail::assertNothingSent();
    }

    public function test_honeypot_submissions_are_dropped_silently(): void
    {
        $this->configureMail();

        $this->postJson('/contact', [...self::VALID, 'website' => 'http://spam.example'])->assertOk();
        Mail::assertNothingSent();
    }

    public function test_header_injection_is_neutralised(): void
    {
        $this->configureMail();

        $this->postJson('/contact', [...self::VALID, 'name' => "Jane\r\nBcc: x@evil.test", 'subject' => "Hi\nBcc: x@evil.test"])->assertOk();

        Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail) => ! preg_match('/[\r\n]/', $mail->senderName.$mail->topic));
    }

    public function test_without_js_it_redirects_back_to_the_contact_section(): void
    {
        $this->configureMail();

        $this->post('/contact', [...self::VALID, 'locale' => 'id'])
            ->assertRedirect(url('/id').'#contact')
            ->assertSessionHas('contact_sent', true);

        $this->post('/contact', ['name' => 'x'])->assertRedirect(url('/').'#contact')->assertSessionHasErrors(['email', 'message'], null, 'contact');
    }

    public function test_submissions_are_rate_limited(): void
    {
        $this->configureMail();

        foreach (range(1, 3) as $i) {
            $this->postJson('/contact', self::VALID)->assertOk();
        }
        $this->postJson('/contact', self::VALID)->assertStatus(429);
    }

    public function test_settings_store_smtp_password_encrypted_and_never_expose_it(): void
    {
        $this->actingAs(User::factory()->create());

        $component = Livewire::test(Settings::class)->set('tab', 'email')
            ->set('contact_email', 'owner@example.com')
            ->set('mail_host', 'smtp.example.com')
            ->set('mail_port', '465')
            ->set('mail_encryption', 'ssl')
            ->set('mail_from_address', 'no-reply@example.com')
            ->set('mail_password', 's3cret-pass')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('mail_password', '');

        $stored = Setting::get('mail_password');
        $this->assertNotSame('s3cret-pass', $stored);
        $this->assertSame('s3cret-pass', Crypt::decryptString($stored));

        // Saving again with an empty password keeps the stored one.
        $component->call('save')->assertHasNoErrors();
        $this->assertSame('s3cret-pass', Crypt::decryptString(Setting::get('mail_password')));
        Livewire::test(Settings::class)->assertSet('mail_password', '')->assertDontSee('s3cret-pass');

        Livewire::test(Settings::class)->set('mail_host', 'bad host;rm')->call('save')->assertHasErrors('mail_host')->assertSet('tab', 'email');
    }
}
