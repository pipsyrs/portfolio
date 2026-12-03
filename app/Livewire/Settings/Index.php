<?php

namespace App\Livewire\Settings;

use App\Models\Setting;
use App\Support\Locales;
use App\Support\Uploads;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Settings')]
class Index extends Component
{
    use WithFileUploads;

    public const TABS = ['general' => 'General', 'seo' => 'SEO', 'appearance' => 'Appearance', 'integrations' => 'Integrations'];

    private const TEXT_FIELDS = ['site_name', 'tagline', 'default_language', 'meta_title', 'meta_description', 'theme', 'accent_color', 'ga_id', 'contact_email'];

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
            'contact_email' => ['nullable', 'email', 'max:255'],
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
        ];
    }

    protected function validationAttributes(): array
    {
        return ['ga_id' => 'Google Analytics ID', 'og_image' => 'OG image', 'meta_title' => 'meta title', 'meta_description' => 'meta description'];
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
        'ga_id' => 'integrations', 'contact_email' => 'integrations',
    ];

    public function save(): void
    {
        try {
            $data = $this->validate();
        } catch (ValidationException $e) {
            $this->tab = self::FIELD_TABS[array_key_first($e->errors())] ?? $this->tab;
            throw $e;
        }
        $values = collect($data)->only(self::TEXT_FIELDS)->map(fn ($v) => $v ?? '')->all();
        $values['accent_color'] = strtoupper($values['accent_color']);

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
        $this->reset('logo', 'favicon', 'og_image');
        // A changed default language changes which language the translation fields hold.
        $this->fillTranslations();
        $this->dispatch('theme-default', mode: $values['theme']);
        $this->dispatch('toast', message: 'Settings saved');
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
            'previews' => collect(self::UPLOADS)->keys()->mapWithKeys(fn ($p) => [$p => $this->previewFor($p)])->all(),
            'accentPresets' => ['#4F46E5', '#2563EB', '#0891B2', '#059669', '#D97706', '#DB2777', '#7C3AED', '#0F172A'],
        ]);
    }
}
