<?php

namespace Tests\Feature;

use App\Livewire\Projects\Edit as ProjectEdit;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Tests\TestCase;

class AutoTranslateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDefer();
        Http::preventStrayRequests();
    }

    /** Fake DeepL: prefixes every text with "ID:" (or returns $html for HTML requests when given). */
    private function fakeDeepL(string $key = 'test-key:fx', ?string $html = null): void
    {
        config(['services.deepl.key' => $key]);
        Http::fake(['*deepl.com/v2/translate' => fn (Request $request) => Http::response(['translations' => array_map(
            fn ($text) => ['detected_source_language' => 'EN', 'text' => isset($request['tag_handling']) && $html !== null ? $html : 'ID:'.$text],
            $request['text'],
        )])]);
    }

    private function project(array $attributes = []): Project
    {
        return Project::query()->create($attributes + ['title' => 'Alpha', 'slug' => 'alpha', 'status' => 'published', 'category' => 'api',
            'summary' => 'Fast API', 'description' => '<p>Built <strong>it</strong></p>']);
    }

    public function test_saving_in_the_dashboard_translates_every_field(): void
    {
        $this->fakeDeepL();
        $this->actingAs(User::factory()->create());

        Livewire::test(ProjectEdit::class)
            ->set('form.title', 'My App')->set('form.category', 'web_app')->set('form.status', 'published')
            ->set('form.summary', 'Ships fast')->set('form.description', '<p>Hello <strong>world</strong></p>')
            ->call('save')->assertHasNoErrors();

        $translated = Project::query()->sole()->translations['id'];
        $this->assertSame('ID:My App', $translated['title']);
        $this->assertSame('ID:Ships fast', $translated['summary']);
        $this->assertStringContainsString('<strong>world</strong>', $translated['description']);

        Http::assertSent(fn (Request $r) => $r->url() === 'https://api-free.deepl.com/v2/translate'
            && $r->hasHeader('Authorization', 'DeepL-Auth-Key test-key:fx')
            && $r['source_lang'] === 'EN' && $r['target_lang'] === 'ID' && ! isset($r['tag_handling']) && $r['text'] === ['My App', 'Ships fast']);
        Http::assertSent(fn (Request $r) => ($r['tag_handling'] ?? null) === 'html' && $r['text'] === ['<p>Hello <strong>world</strong></p>']);
        Http::assertSentCount(2);
    }

    public function test_changed_text_is_retranslated(): void
    {
        $this->fakeDeepL();
        $project = $this->project();
        $this->assertSame('ID:Alpha', $project->fresh()->translations['id']['title']);

        $project->fresh()->update(['title' => 'Beta']);
        $this->assertSame('ID:Beta', $project->fresh()->translations['id']['title']);
        $this->assertSame('ID:Fast API', $project->fresh()->translations['id']['summary']);

        // Clearing a field removes its translation too.
        $project->fresh()->update(['role' => 'Lead']);
        $project->fresh()->update(['role' => null]);
        $this->assertArrayNotHasKey('role', $project->fresh()->translations['id']);

        // An unrelated save sends nothing.
        $count = count(Http::recorded());
        $project->fresh()->update(['status' => 'draft']);
        $this->assertCount($count, Http::recorded());
    }

    public function test_translated_html_is_sanitised(): void
    {
        $this->fakeDeepL(html: '<p onclick="x()">Dibangun</p><script>alert(1)</script><a href="javascript:alert(1)">x</a>');
        $translation = $this->project()->fresh()->translations['id']['description'];

        $this->assertStringStartsWith('<p>Dibangun</p>', $translation);
        foreach (['<script', 'onclick', 'javascript:', 'alert'] as $needle) {
            $this->assertStringNotContainsString($needle, $translation);
        }
    }

    public function test_nothing_is_sent_without_a_key(): void
    {
        $this->assertNull($this->project()->fresh()->translations);
    }

    public function test_deepl_failure_does_not_break_saving(): void
    {
        config(['services.deepl.key' => 'test-key']);
        Http::fake(['*' => Http::response(['message' => 'Quota exceeded'], 456)]);
        Log::spy();

        $project = $this->project();

        $this->assertNotNull($project->fresh());
        $this->assertNull($project->fresh()->translations);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.deepl.com/v2/translate');
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => $message === 'Auto translation failed');
    }

    public function test_without_deepl_changed_text_falls_back_to_the_default_language(): void
    {
        $project = $this->project();
        $project->forceFill(['translations' => ['id' => ['title' => 'Judul', 'summary' => 'Ringkas']]])->save();
        $project->update(['title' => 'Gamma']);

        $this->assertSame('Gamma', $project->fresh()->translate('title', 'id'));
        $this->assertSame('Ringkas', $project->fresh()->translate('summary', 'id'));
        Http::assertNothingSent();
    }

    public function test_settings_and_a_non_english_default_language_are_supported(): void
    {
        Setting::put(['default_language' => 'id']);
        $this->fakeDeepL();

        Setting::put(['tagline' => 'Membangun web']);

        $this->assertSame('ID:Membangun web', Setting::translations()['en']['tagline']);
        Http::assertSent(fn (Request $r) => $r['source_lang'] === 'ID' && $r['target_lang'] === 'EN-US');
        $this->assertSame('ID:Membangun web', Setting::translated('tagline', 'en'));
    }

    public function test_backfill_command_fills_missing_translations_only(): void
    {
        $this->artisan('content:translate')->expectsOutput('Set DEEPL_APIKEY in .env first.')->assertFailed();

        $project = $this->project();
        $project->forceFill(['translations' => ['id' => ['title' => 'Judul lama']]])->save();
        Service::query()->create(['title' => 'APIs', 'icon' => 'code', 'short_description' => 'Fast', 'is_active' => true]);
        Setting::put(['tagline' => 'Hello']);

        $this->fakeDeepL();
        $this->artisan('content:translate')->expectsOutput('5 field(s) translated into Bahasa Indonesia.')->assertSuccessful();

        $this->assertSame(['title' => 'Judul lama', 'summary' => 'ID:Fast API'], array_intersect_key($project->fresh()->translations['id'], ['title' => 1, 'summary' => 1]));
        $this->assertSame('ID:Fast', Service::query()->sole()->translations['id']['short_description']);
        $this->assertSame('ID:Hello', Setting::translations()['id']['tagline']);

        $this->artisan('content:translate --force')->assertSuccessful();
        $this->assertSame('ID:Alpha', $project->fresh()->translations['id']['title']);
    }
}
