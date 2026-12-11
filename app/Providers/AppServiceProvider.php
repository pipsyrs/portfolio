<?php

namespace App\Providers;

use App\Models\Activity;
use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Never show stack traces (code, config, queries) to visitors in production, even if APP_DEBUG is left on.
        if ($this->app->isProduction() && config('app.debug')) {
            config(['app.debug' => false]);
        }

        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers()
            ->when($this->app->isProduction(), fn ($rule) => $rule->uncompromised()));

        RateLimiter::for('contact', fn (Request $request) => [
            Limit::perMinute(3)->by('contact-min:'.$request->ip()),
            Limit::perDay(20)->by('contact-day:'.$request->ip()),
        ]);

        View::composer(['layouts::*', 'layouts.*', 'partials.head', 'partials.logo'], function ($view) {
            $view->with('appSettings', Setting::allValues());
        });

        View::composer('partials.topbar', function ($view) {
            $view->with('recentActivities', Activity::query()->latest('created_at')->limit(5)->get());
        });
    }
}
