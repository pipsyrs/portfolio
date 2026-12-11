<?php

namespace App\Models;

use App\Support\AutoTranslate;
use App\Support\PortfolioContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'settings.all';

    public const DEFAULTS = [
        'site_name' => 'Portfolio',
        'tagline' => '',
        'logo_path' => null,
        'favicon_path' => null,
        'default_language' => 'en',
        'meta_title' => '',
        'meta_description' => '',
        'og_image_path' => null,
        'theme' => 'system',
        'accent_color' => '#4F46E5',
        'ga_id' => '',
        'contact_email' => '',
        // Outgoing SMTP for the contact form (App\Support\SiteMailer). The password is stored encrypted.
        'mail_host' => '',
        'mail_port' => '587',
        'mail_encryption' => 'tls',
        'mail_username' => '',
        'mail_password' => null,
        'mail_from_address' => '',
        // JSON {locale: {key: value}} for the TRANSLATABLE keys.
        'translations' => null,
        // AutoTranslate::VERSION the stored translations were made with (content:translate).
        'translations_version' => 0,
    ];

    public const TRANSLATABLE = ['tagline', 'meta_title', 'meta_description'];

    /** @return array<string, mixed> */
    public static function allValues(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());

        return array_merge(self::DEFAULTS, array_intersect_key($stored, self::DEFAULTS));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::allValues()[$key] ?? $default;
    }

    /** @param array<string, mixed> $values */
    public static function put(array $values): void
    {
        // A changed translatable setting loses its outdated translation in the same write.
        $changed = array_keys(array_diff_assoc(array_intersect_key($values, array_flip(self::TRANSLATABLE)), self::allValues()));
        if ($changed && ! array_key_exists('translations', $values)) {
            $values['translations'] = AutoTranslate::forget(self::translations(), $changed) ?: null;
        }

        foreach (array_intersect_key($values, self::DEFAULTS) as $key => $value) {
            $value = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget(self::CACHE_KEY);
        PortfolioContent::flush();

        if (AutoTranslate::enabled()) {
            $fields = AutoTranslate::pending(
                array_intersect_key(self::allValues(), array_flip(self::TRANSLATABLE)),
                self::translations(),
            );
            if ($fields) {
                AutoTranslate::later(fn () => AutoTranslate::settings($fields));
            }
        }
    }

    /** @return array<string, array<string, string>> */
    public static function translations(): array
    {
        $decoded = json_decode((string) self::get('translations'), true);

        return is_array($decoded) ? $decoded : [];
    }

    /** A TRANSLATABLE setting in $locale, falling back to the value as written. */
    public static function translated(string $key, string $locale): string
    {
        $value = self::translations()[$locale][$key] ?? null;

        return (string) (filled($value) ? $value : self::get($key));
    }
}
