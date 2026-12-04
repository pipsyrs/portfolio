<?php

namespace Tests\Feature;

use App\Livewire\Profile\Edit as ProfileEdit;
use App\Livewire\Services\Edit as ServiceEdit;
use App\Livewire\Settings\Index as Settings;
use App\Models\Career;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Support\PortfolioContent;
use Database\Seeders\LandingFieldsSeeder;
use Database\Seeders\PortfolioContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    private function seedContent(): void
    {
        $this->seed([PortfolioContentSeeder::class, LandingFieldsSeeder::class]);
    }

    public function test_home_renders_public_content_with_seo_tags(): void
    {
        $this->seedContent();

        $this->get('/')->assertOk()
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('<html lang="en" class="dark"', false)
            ->assertSee('Apip Rahman Syahidan')
            ->assertSee('Available for freelance · Q1 2027')
            ->assertSee('40+')
            ->assertSee('<link rel="canonical" href="'.url('/').'" data-head>', false)
            ->assertSee('hreflang="id" href="'.url('/id').'"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('id="work"', false)
            ->assertSee('Designed and built Laravel')
            ->assertSee('<li><p>Designed and built Laravel', false);
    }

    public function test_theme_and_language_switch_hooks_are_rendered(): void
    {
        $this->seedContent();

        $this->get('/')->assertOk()
            ->assertSee('<html lang="en" class="dark"', false)
            ->assertSee("localStorage.getItem('landing-theme')", false)
            ->assertSee('data-theme-toggle aria-pressed="true" aria-label="Dark mode"', false)
            ->assertSee('data-locale-group="header"', false)
            ->assertSee('href="'.url('/id').'" hreflang="id" lang="id" title="Bahasa Indonesia" data-locale-link', false)
            ->assertSee('<link rel="canonical" href="'.url('/').'" data-head>', false)
            ->assertSee('<script type="application/ld+json" data-head>', false);

        $this->get('/id')->assertSee('aria-label="Mode gelap"', false);
    }

    public function test_home_renders_with_an_empty_database(): void
    {
        $this->get('/')->assertOk()->assertSee('Portfolio');
        $this->get('/id')->assertOk();
    }

    public function test_only_public_content_is_shown(): void
    {
        $this->seedContent();
        User::factory()->create(['email' => 'secret-admin@example.com']);
        Project::query()->create(['title' => 'Secret Draft', 'slug' => 'secret-draft', 'status' => 'draft', 'category' => 'api']);
        Service::query()->create(['title' => 'Hidden Service', 'icon' => 'code', 'short_description' => 'x', 'is_active' => false]);

        $body = $this->get('/')->assertOk()->getContent();
        foreach (['Secret Draft', 'Hidden Service', 'secret-admin@example.com'] as $needle) {
            $this->assertStringNotContainsString($needle, $body);
        }
        $this->get('/projects/secret-draft')->assertNotFound();
    }

    public function test_project_page_renders_sanitized_rich_text(): void
    {
        $this->seedContent();
        // Written straight to the database, bypassing the model: rendering must still sanitise.
        DB::table('projects')->where('slug', 'kopi-sawah')->update(['description' => '<h2>Hi</h2><script>alert(1)</script>'
            .'<p onclick="alert(1)" style="color:red"><a href="javascript:alert(1)">x</a><img src=x onerror=alert(1)><iframe src="https://evil.test"></iframe></p>']);
        PortfolioContent::flush();

        $body = $this->get('/projects/kopi-sawah')->assertOk()
            ->assertSee('<h2>Hi</h2>', false)
            ->assertSee('"@type":"CreativeWork"', false)
            ->getContent();

        foreach (['<script>alert(1)', 'javascript:alert', 'onerror', 'onclick', '<iframe', 'color:red'] as $payload) {
            $this->assertStringNotContainsString($payload, $body);
        }
        $this->get('/projects/..%2F..%2Fetc')->assertNotFound();
        $this->get('/projects/unknown')->assertNotFound();
    }

    public function test_user_content_is_escaped(): void
    {
        $this->seedContent();
        Service::query()->first()->update(['title' => '<img src=x onerror=alert(1)>']);
        Setting::put(['accent_color' => 'red;}</style><script>alert(1)</script>']);

        $body = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('<img src=x onerror', $body);
        $this->assertStringNotContainsString('<script>alert(1)', $body);
        $this->assertStringContainsString('--brand: #4F46E5', $body);
    }

    public function test_translated_content_falls_back_to_the_default_language(): void
    {
        $this->seedContent();
        $service = Service::query()->orderBy('sort_order')->first();
        $service->forceFill(['translations' => ['id' => ['title' => 'Pengembangan Produk']]])->save();

        $this->get('/id')->assertOk()
            ->assertSee('<html lang="id"', false)
            ->assertSee('Pengembangan Produk')
            ->assertSee('Apa yang bisa saya bantu')
            ->assertSee($service->short_description) // not translated → English
            ->assertSee('<link rel="canonical" href="'.url('/id').'" data-head>', false);

        $this->get('/')->assertSee($service->title)->assertDontSee('Pengembangan Produk');
        $this->get('/id/projects/kopi-sawah')->assertOk()->assertSee('Semua proyek');
    }

    public function test_default_language_has_no_prefix(): void
    {
        $this->seedContent();
        $this->get('/en')->assertRedirect('/')->assertStatus(301);
        $this->get('/en/projects/kopi-sawah')->assertStatus(301);

        Setting::put(['default_language' => 'id']);
        $this->get('/')->assertOk()->assertSee('<html lang="id"', false);
        $this->get('/id')->assertStatus(301);
        $this->get('/en')->assertOk()->assertSee('<html lang="en" class="dark"', false);
        $this->get('/fr')->assertNotFound();
    }

    public function test_career_period_and_labels_are_localised(): void
    {
        $this->seedContent();
        $current = Career::query()->first();
        $current->update(['is_current' => true, 'end_date' => null]);

        $this->get('/id')->assertSee('Sekarang')->assertSee(__($current->employment_type->label(), [], 'id'));
    }

    public function test_hero_terminal_and_locations_are_localised(): void
    {
        $this->seedContent();
        $career = Career::query()->first();
        $career->update(['location' => 'Remote']);
        $career->forceFill(['translations' => ['id' => ['location' => 'Jarak jauh']]])->save();

        $key = fn (string $name) => '<span class="k">"'.$name.'"</span>';
        $this->get('/')->assertSee($key('experience'), false)->assertSee('+ yrs')->assertSee('Remote');
        $this->get('/id')->assertSee($key('pengalaman'), false)->assertDontSee($key('experience'), false)
            ->assertSee('+ thn')->assertDontSee('+ yrs')->assertSee('Jarak jauh')->assertDontSee('Remote');
    }

    public function test_content_cache_is_flushed_on_change(): void
    {
        $this->seedContent();
        $this->get('/')->assertSee('Apip Rahman');

        Setting::put(['site_name' => 'Renamed Site']);
        $this->get('/')->assertSee('Renamed Site');
        $this->get('/id')->assertSee('Renamed Site');

        Project::query()->where('slug', 'kknt')->first()->delete();
        $this->get('/projects/kknt')->assertNotFound();
    }

    public function test_sitemap_lists_every_page_in_both_languages(): void
    {
        $this->seedContent();

        $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.url('/').'</loc>', false)
            ->assertSee('<loc>'.url('/id/projects/kopi-sawah').'</loc>', false)
            ->assertSee('hreflang="id"', false);
    }

    public function test_translations_follow_the_default_language_text(): void
    {
        $this->seedContent();
        $this->actingAs(User::factory()->create());
        $service = Service::query()->first();
        $service->forceFill(['translations' => ['id' => ['title' => 'Judul', 'short_description' => 'Ringkas']]])->save();
        $this->assertSame('Judul', $service->translate('title', 'id'));
        $this->assertNotSame('Judul', $service->translate('title', 'en'));

        // No hand-written translations in the dashboard: an edited field drops its outdated translation.
        Livewire::test(ServiceEdit::class, ['service' => $service])
            ->assertDontSeeHtml('translations.')
            ->set('form.title', 'Renamed')->call('save')->assertHasNoErrors();
        $this->assertSame(['id' => ['short_description' => 'Ringkas']], $service->fresh()->translations);
        $this->assertSame('Renamed', $service->fresh()->translate('title', 'id'));

        Livewire::test(ProfileEdit::class)->assertDontSeeHtml('translations.');

        Setting::put(['translations' => ['id' => ['tagline' => 'Lama', 'meta_title' => 'Judul']]]);
        Livewire::test(Settings::class)->assertDontSeeHtml('translations.')
            ->set('tagline', 'Web apps that scale.')->call('save')->assertHasNoErrors();
        $this->assertSame('Web apps that scale.', Setting::translated('tagline', 'id'));
        $this->assertSame('Judul', Setting::translated('meta_title', 'id'));
    }
}
