<?php

namespace App\Http\Controllers;

use App\Support\Locales;
use App\Support\PortfolioContent;
use App\Support\SiteMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function home(Request $request): View|RedirectResponse
    {
        $locale = $this->locale($request);
        if ($locale instanceof RedirectResponse) {
            return $locale;
        }

        return view('landing.home', [
            'content' => PortfolioContent::portfolio($locale),
            'alternates' => $this->alternates(''),
            'contactForm' => SiteMailer::configured(),
        ]);
    }

    public function project(Request $request): View|RedirectResponse
    {
        // Read by name: route parameters are passed positionally and {locale} is optional.
        $slug = (string) $request->route('slug');
        $locale = $this->locale($request, "projects/{$slug}");
        if ($locale instanceof RedirectResponse) {
            return $locale;
        }

        $project = PortfolioContent::project($slug, $locale);
        abort_unless($project, 404);

        $content = PortfolioContent::portfolio($locale);
        $slugs = array_column($content['projects'], 'slug');
        $next = $content['projects'][(array_search($slug, $slugs, true) + 1) % count($slugs)];

        return view('landing.project', [
            'content' => $content,
            'project' => $project,
            'next' => $next['slug'] === $slug ? null : $next,
            'alternates' => $this->alternates("projects/{$slug}"),
        ]);
    }

    public function sitemap(): Response
    {
        $content = PortfolioContent::portfolio();
        $paths = ['', ...array_map(fn ($p) => 'projects/'.$p['slug'], $content['projects'])];

        return response()->view('landing.sitemap', [
            'entries' => array_map(fn ($path) => $this->alternates($path), $paths),
            'locales' => array_keys(Locales::SUPPORTED),
        ])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** Sets the app locale from the URL; the default language is only served without a prefix. */
    private function locale(Request $request, string $path = ''): string|RedirectResponse
    {
        $locale = $request->route('locale');
        if ($locale === Locales::default()) {
            return redirect(Locales::url($locale, $path), 301);
        }
        $locale ??= Locales::default();
        app()->setLocale($locale);

        return $locale;
    }

    /** @return array<string, string> locale => URL of the same page */
    private function alternates(string $path): array
    {
        $urls = [];
        foreach (array_keys(Locales::SUPPORTED) as $locale) {
            $urls[$locale] = Locales::url($locale, $path);
        }

        return $urls;
    }
}
