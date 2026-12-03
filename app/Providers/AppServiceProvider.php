<?php

namespace App\Providers;

use App\Models\Activity;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers()
            ->when($this->app->isProduction(), fn ($rule) => $rule->uncompromised()));

        View::composer(['layouts::*', 'layouts.*', 'partials.head', 'partials.logo'], function ($view) {
            $view->with('appSettings', Setting::allValues());
        });

        View::composer('partials.topbar', function ($view) {
            $view->with('recentActivities', Activity::query()->latest('created_at')->limit(5)->get());
        });
    }
}
