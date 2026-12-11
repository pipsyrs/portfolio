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
use Illuminate\Console\Command;
use Throwable;

/**
 * Translates content saved before DeepL was set up (or everything, with --force). Runs at
 * container start; after an AutoTranslate::VERSION bump it re-translates everything once.
 */
class TranslateContent extends Command
{
    protected $signature = 'content:translate {--force : Also re-translate fields that already have a translation}';

    protected $description = 'Fill missing translations with DeepL';

    private const MODELS = [Profile::class, Service::class, Project::class, Career::class, Certification::class, Specialist::class];

    public function handle(): int
    {
        if (! DeepL::configured()) {
            $this->error('Set DEEPL_APIKEY in .env first.');

            return self::FAILURE;
        }

        $outdated = (int) Setting::get('translations_version') < AutoTranslate::VERSION;
        $force = $this->option('force') || $outdated;
        $count = 0;
        try {
            foreach (self::MODELS as $class) {
                foreach ($class::query()->lazyById() as $model) {
                    $fields = $this->fields($model->only($class::TRANSLATABLE), $model->translations ?? [], $force);
                    $count += $fields ? AutoTranslate::model($model, $fields) : 0;
                }
            }
            $settings = array_intersect_key(Setting::allValues(), array_flip(Setting::TRANSLATABLE));
            $fields = $this->fields($settings, Setting::translations(), $force);
            $count += $fields ? AutoTranslate::settings($fields) : 0;
        } catch (Throwable $e) {
            $this->error('DeepL request failed: '.$e->getMessage());
            $this->line("{$count} field(s) were translated before the failure.");

            return self::FAILURE;
        }

        if ($outdated) {
            Setting::put(['translations_version' => AutoTranslate::VERSION]);
        }
        $this->info("{$count} field(s) translated.");

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function fields(array $base, array $translations, bool $force): array
    {
        return $force ? array_keys(array_filter($base, 'filled')) : AutoTranslate::pending($base, $translations);
    }
}
