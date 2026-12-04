<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\LandingController;
use App\Livewire;
use App\Support\Locales;
use Illuminate\Support\Facades\Route;

// Public portfolio. The default language has no URL prefix; the other one is /{locale}/…
Route::controller(LandingController::class)->name('landing.')->group(function () {
    $slug = '[a-z0-9]+(?:-[a-z0-9]+)*';
    $locales = array_keys(Locales::SUPPORTED);

    Route::get('/', 'home')->name('home');
    Route::get('/projects/{slug}', 'project')->where('slug', $slug)->name('project');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('/{locale}', 'home')->whereIn('locale', $locales)->name('home.localized');
    Route::get('/{locale}/projects/{slug}', 'project')->whereIn('locale', $locales)->where('slug', $slug)->name('project.localized');
});

Route::post('/contact', ContactController::class)->middleware('throttle:contact')->name('contact.send');

// Admin dashboard.
Route::prefix('heyho')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::livewire('/login', Livewire\Auth\Login::class)->name('login');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', LogoutController::class)->name('logout');

        Route::livewire('/', Livewire\Dashboard::class)->name('dashboard');
        Route::livewire('/profile', Livewire\Profile\Edit::class)->name('profile');
        Route::livewire('/careers', Livewire\Careers\Index::class)->name('careers');
        Route::livewire('/careers/create', Livewire\Careers\Edit::class)->name('careers.create');
        Route::livewire('/careers/{career}/edit', Livewire\Careers\Edit::class)->name('careers.edit');
        Route::livewire('/services', Livewire\Services\Index::class)->name('services');
        Route::livewire('/services/create', Livewire\Services\Edit::class)->name('services.create');
        Route::livewire('/services/{service}/edit', Livewire\Services\Edit::class)->name('services.edit');
        Route::livewire('/projects', Livewire\Projects\Index::class)->name('projects.index');
        Route::livewire('/projects/create', Livewire\Projects\Edit::class)->name('projects.create');
        Route::livewire('/projects/{project}/edit', Livewire\Projects\Edit::class)->name('projects.edit');
        Route::livewire('/certifications', Livewire\Certifications\Index::class)->name('certifications');
        Route::livewire('/certifications/create', Livewire\Certifications\Edit::class)->name('certifications.create');
        Route::livewire('/certifications/{certification}/edit', Livewire\Certifications\Edit::class)->name('certifications.edit');

        Route::prefix('master-data')->name('master.')->group(function () {
            Route::livewire('/infra-tools', Livewire\MasterData\InfraTools::class)->name('infra');
            Route::livewire('/infra-tools/create', Livewire\MasterData\EditInfraTool::class)->name('infra.create');
            Route::livewire('/infra-tools/{infraTool}/edit', Livewire\MasterData\EditInfraTool::class)->name('infra.edit');
            Route::livewire('/tech-stacks', Livewire\MasterData\TechStacks::class)->name('tech');
            Route::livewire('/tech-stacks/create', Livewire\MasterData\EditTechStack::class)->name('tech.create');
            Route::livewire('/tech-stacks/{techStack}/edit', Livewire\MasterData\EditTechStack::class)->name('tech.edit');
            Route::livewire('/specialists', Livewire\MasterData\Specialists::class)->name('specialists');
            Route::livewire('/specialists/create', Livewire\MasterData\EditSpecialist::class)->name('specialists.create');
            Route::livewire('/specialists/{specialist}/edit', Livewire\MasterData\EditSpecialist::class)->name('specialists.edit');
        });

        Route::livewire('/settings', Livewire\Settings\Index::class)->name('settings');
        Route::livewire('/account', Livewire\Account\Index::class)->name('account');
    });
});
