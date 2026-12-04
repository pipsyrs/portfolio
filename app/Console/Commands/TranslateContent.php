<?php

namespace App\Console\Commands;

use App\Models\Career;
use App\Models\Certification;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Specialist;
use App\Support\AutoTranslate;
use App\Support\DeepL;
use App\Support\Locales;
use Illuminate\Console\Command;
use Throwable;

/** Translates content saved before DeepL was set up (or everything, with --force). */
class TranslateContent extends Command
{
    protected $signature = 'content:translate {--force : Also re-translate fields that already have a translation}';

    protected $description = 'Fill missing secondary-language translations with DeepL';

    private const MODELS = [Profile::class, Service::class, Project::class, Career::class, Certification::class, Specialist::class];

    public function handle(): int
    {
        if (! DeepL::configured()) {
            $this->error('Set DEEPL_APIKEY in .env first.');

            return self::FAILURE;
        }

        $locale = Locales::secondary();
        $count = 0;
        try {
            foreach (self::MODELS as $class) {
                foreach ($class::query()->lazyById() as $model) {
                    $count += AutoTranslate::model($model, $this->fields($model->only($class::TRANSLATABLE), $model->translations[$locale] ?? []));
                }
            }
            $settings = array_intersect_key(Setting::allValues(), array_flip(Setting::TRANSLATABLE));
            $count += AutoTranslate::settings($this->fields($settings, Setting::translations()[$locale] ?? []));
        } catch (Throwable $e) {
            $this->error('DeepL request failed: '.$e->getMessage());
            $this->line("{$count} field(s) were translated before the failure.");

            return self::FAILURE;
        }

        $this->info("{$count} field(s) translated into ".Locales::SUPPORTED[$locale].'.');

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function fields(array $base, array $translated): array
    {
        return $this->option('force')
            ? array_keys(array_filter($base, 'filled'))
            : AutoTranslate::pending($base, [], $translated, $translated);
    }
}
