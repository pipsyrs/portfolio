<?php

namespace App\Livewire\Settings;

use App\Mail\ContactMessage;
use App\Models\Setting;
use App\Support\Locales;
use App\Support\SiteMailer;
use App\Support\Uploads;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

#[Title('Settings')]
class Index extends Component
{
    use WithFileUploads;

    public const TABS = ['general' => 'General', 'seo' => 'SEO', 'appearance' => 'Appearance', 'email' => 'Email', 'integrations' => 'Integrations'];

    private const TEXT_FIELDS = ['site_name', 'tagline', 'default_language', 'meta_title', 'meta_description', 'theme', 'accent_color', 'ga_id', 'contact_email',
        'mail_host', 'mail_port', 'mail_encryption', 'mail_username', 'mail_from_address'];

    /** upload property => setting key */
    private const UPLOADS = ['logo' => 'logo_path', 'favicon' => 'favicon_path', 'og_image' => 'og_image_path'];

    #[Url(except: 'general')]
    public string $tab = 'general';

    public string $site_name = '';

    public string $tagline = '';

    public string $default_language = 'en';

    public string $meta_title = '';

    public string $meta_description = '';

    public string $theme = 'system';

    public string $accent_color = '#4F46E5';

    public string $ga_id = '';

    public string $contact_email = '';

    public string $mail_host = '';

    public string $mail_port = '587';

    public string $mail_encryption = 'tls';

    public string $mail_username = '';

    /** Write-only: never filled from the database, so the stored secret never reaches the browser. */
    public string $mail_password = '';

    public string $mail_from_address = '';

    /** @var array<string, string> TRANSLATABLE settings in the secondary language */
    public array $translations = [];

    public $logo = null;

    public $favicon = null;

    public $og_image = null;

    public function mount(): void
    {
        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'general';
        }
        foreach (self::TEXT_FIELDS as $field) {
            $this->{$field} = (string) Setting::get($field);
        }
        $this->fillTranslations();
    }

    protected function rules(): array
    {
        $rules = [
            'site_name' => ['required', 'string', 'max:60'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'default_language' => ['required', 'in:'.implode(',', array_keys(Locales::SUPPORTED))],
            'meta_title' => ['nullable', 'string', 'max:60'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'theme' => ['required', 'in:light,dark,system'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'ga_id' => ['nullable', 'string', 'max:20', 'regex:/^G-[A-Z0-9]{4,16}$/'],
            'contact_email' => ['nullable', 'email', 'max:255', 'required_with:mail_host'],
            'mail_host' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9.-]+$/'],
            'mail_port' => ['required', 'integer', 'between:1,65535'],
            'mail_encryption' => ['required', 'in:'.implode(',', array_keys(SiteMailer::ENCRYPTION))],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'favicon' => ['nullable', 'image', 'mimes:png', 'max:512', 'dimensions:max_width=512,max_height=512'],
            'og_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ];

        $rules['translations'] = ['array'];
        foreach (Setting::TRANSLATABLE as $key) {
            $rules["translations.{$key}"] = ['nullable', 'string', ...array_slice($rules[$key], 2)];
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'accent_color.regex' => 'Use a hex colour like #4F46E5.',
            'ga_id.regex' => 'Use a GA4 measurement ID like G-XXXXXXXXXX.',
            'mail_host.regex' => 'Use a host name like smtp.example.com.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'ga_id' => 'Google Analytics ID', 'og_image' => 'OG image', 'meta_title' => 'meta title', 'meta_description' => 'meta description',
            'contact_email' => 'recipient email', 'mail_host' => 'SMTP host', 'mail_port' => 'port', 'mail_encryption' => 'encryption',
            'mail_username' => 'username', 'mail_password' => 'password', 'mail_from_address' => 'sender email',
        ];
    }

    public function updated(string $property): void
    {
        if (array_key_exists($property, self::UPLOADS)) {
            $this->validateOnly($property);
        }
    }

    /** Which tab holds each field, so a failed save can show the first error. */
    private const FIELD_TABS = [
        'site_name' => 'general', 'tagline' => 'general', 'default_language' => 'general', 'logo' => 'general', 'favicon' => 'general',
        'meta_title' => 'seo', 'meta_description' => 'seo', 'og_image' => 'seo',
        'translations.tagline' => 'general', 'translations.meta_title' => 'seo', 'translations.meta_description' => 'seo',
        'theme' => 'appearance', 'accent_color' => 'appearance',
        'ga_id' => 'integrations',
        'contact_email' => 'email', 'mail_host' => 'email', 'mail_port' => 'email', 'mail_encryption' => 'email',
        'mail_username' => 'email', 'mail_password' => 'email', 'mail_from_address' => 'email',
    ];

    public function save(): void
    {
        try {
            $data = $this->validate();
            if (filled($data['mail_host']) && ! SiteMailer::senderAddress($data)) {
                throw ValidationException::withMessages(['mail_from_address' => 'Enter the SMTP account’s email here, or use an email address as the username.']);
            }
        } catch (ValidationException $e) {
            $this->tab = self::FIELD_TABS[array_key_first($e->errors())] ?? $this->tab;
            throw $e;
        }
        $values = collect($data)->only(self::TEXT_FIELDS)->map(fn ($v) => $v ?? '')->all();
        $values['accent_color'] = strtoupper($values['accent_color']);
        if (filled($data['mail_password'] ?? null)) {
            $values['mail_password'] = SiteMailer::encryptPassword($data['mail_password']);
        }

        $translations = Setting::translations();
        $secondary = Locales::secondary();
        $translations[$secondary] = array_filter(
            array_intersect_key($data['translations'] ?? [], array_flip(Setting::TRANSLATABLE)),
            fn ($value) => is_string($value) && trim($value) !== '',
        );
        $values['translations'] = array_filter($translations);

        foreach (self::UPLOADS as $property => $key) {
            if ($this->{$property}) {
                $values[$key] = Uploads::replace(Setting::get($key), $property === 'favicon'
                    ? Uploads::file($this->{$property}, 'site')
                    : Uploads::image($this->{$property}, 'site', $property === 'og_image' ? 1200 : 512));
            }
        }

        Setting::put($values);
        $this->reset('logo', 'favicon', 'og_image', 'mail_password');
        // A changed default language changes which language the translation fields hold.
        $this->fillTranslations();
        $this->dispatch('theme-default', mode: $values['theme']);
        $this->dispatch('toast', message: 'Settings saved');
    }

    /** Saves the form, then sends a test message through the saved SMTP settings. */
    public function sendTestEmail(): void
    {
        $this->save();
        if (! SiteMailer::configured()) {
            $this->addError('mail_host', 'Fill in the SMTP host, sender email and recipient email first.');

            return;
        }

        $user = auth()->user();
        try {
            SiteMailer::send(new ContactMessage(
                senderName: (string) $user->name,
                senderEmail: (string) $user->email,
                topic: 'Test email',
                body: 'This is a test from Settings → Email. If you can read it, the contact form can deliver messages.',
                siteName: (string) Setting::get('site_name'),
            ), (string) Setting::get('site_name'));
        } catch (Throwable $e) {
            report($e);
            // Transport messages describe the connection (e.g. auth failed), not secrets; shown to the admin only.
            $this->addError('mail_host', 'Test email failed: '.Str::limit($e->getMessage(), 200));

            return;
        }
        $this->dispatch('toast', message: 'Test email sent to '.Setting::get('contact_email'));
    }

    public function removeMailPassword(): void
    {
        Setting::put(['mail_password' => null]);
        $this->dispatch('toast', message: 'SMTP password removed');
    }

    public function removeUpload(string $property): void
    {
        $key = self::UPLOADS[$property] ?? null;
        abort_unless($key, 404);

        $this->{$property} = null;
        Uploads::delete(Setting::get($key));
        Setting::put([$key => null]);
    }

    private function fillTranslations(): void
    {
        $stored = Setting::translations()[Locales::secondary()] ?? [];
        $this->translations = array_map(fn ($key) => (string) ($stored[$key] ?? ''), array_combine(Setting::TRANSLATABLE, Setting::TRANSLATABLE));
    }

    private function previewFor(string $property): ?string
    {
        $upload = $this->{$property};

        return $upload?->isPreviewable() ? $upload->temporaryUrl() : Uploads::url(Setting::get(self::UPLOADS[$property]));
    }

    public function render()
    {
        return view('livewire.settings.index', [
            'tabs' => self::TABS,
            'languages' => Locales::SUPPORTED,
            'encryptions' => SiteMailer::ENCRYPTION,
            'hasMailPassword' => filled(Setting::get('mail_password')),
            'mailReady' => SiteMailer::configured(),
            'previews' => collect(self::UPLOADS)->keys()->mapWithKeys(fn ($p) => [$p => $this->previewFor($p)])->all(),
            'accentPresets' => ['#4F46E5', '#2563EB', '#0891B2', '#059669', '#D97706', '#DB2777', '#7C3AED', '#0F172A'],
        ]);
    }
}
