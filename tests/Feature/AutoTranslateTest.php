<?php

namespace Tests\Feature;

use App\Livewire\Projects\Edit as ProjectEdit;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Support\AutoTranslate;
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

    /**
     * Fake DeepL: prefixes every text with the target language, e.g. "ID:" (or returns $html for HTML
     * requests when given). Texts with Indonesian words are detected as Indonesian, the rest as English.
     */
    private function fakeDeepL(string $key = 'test-key:fx', ?string $html = null): void
    {
        config(['services.deepl.key' => $key]);
        Http::fake(['*deepl.com/v2/translate' => fn (Request $request) => Http::response(['translations' => array_map(
            fn ($text) => [
                'detected_source_language' => preg_match('/\b(Membangun|Aplikasi|dan|cepat)\b/i', $text) ? 'ID' : 'EN',
                'text' => isset($request['tag_handling']) && $html !== null ? $html : substr($request['target_lang'], 0, 2).':'.$text,
            ],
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
            && ! isset($r['source_lang']) && $r['target_lang'] === 'ID' && ! isset($r['tag_handling']) && $r['text'] === ['My App', 'Ships fast']);
        Http::assertSent(fn (Request $r) => ($r['tag_handling'] ?? null) === 'html' && $r['text'] === ['<p>Hello <strong>world</strong></p>']);
        Http::assertSentCount(2);
    }

    public function test_content_written_in_the_other_language_is_translated_into_the_default(): void
    {
        $this->fakeDeepL();
        $project = $this->project(['title' => 'Aplikasi Kasir', 'summary' => 'Cepat dan aman', 'description' => null]);

        $translations = $project->fresh()->translations;
        $this->assertSame(['en' => ['title' => 'EN:Aplikasi Kasir', 'summary' => 'EN:Cepat dan aman']], $translations);
        $this->assertSame('EN:Aplikasi Kasir', $project->fresh()->translate('title', 'en'));
        $this->assertSame('Aplikasi Kasir', $project->fresh()->translate('title', 'id'));
        Http::assertSent(fn (Request $r) => $r['target_lang'] === 'EN-US' && ! isset($r['source_lang']));

        // Rewriting it in English swaps the direction and drops the old translation.
        $project->fresh()->update(['title' => 'Cashier App']);
        $translations = $project->fresh()->translations;
        $this->assertSame('ID:Cashier App', $translations['id']['title']);
        $this->assertArrayNotHasKey('title', $translations['en']);
        $this->assertSame('Cashier App', $project->fresh()->translate('title', 'en'));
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

        $this->assertSame('EN:Membangun web', Setting::translations()['en']['tagline']);
        Http::assertSent(fn (Request $r) => $r['target_lang'] === 'EN-US');
        Http::assertSentCount(1);
        $this->assertSame('EN:Membangun web', Setting::translated('tagline', 'en'));
        $this->assertSame('Membangun web', Setting::translated('tagline', 'id'));
    }

    public function test_backfill_command_fills_missing_translations_only(): void
    {
        $this->artisan('content:translate')->expectsOutput('Set DEEPL_APIKEY in .env first.')->assertFailed();

        $project = $this->project();
        $project->forceFill(['translations' => ['id' => ['title' => 'Judul lama']]])->save();
        Service::query()->create(['title' => 'APIs', 'icon' => 'code', 'short_description' => 'Fast', 'is_active' => true]);
        Setting::put(['tagline' => 'Hello']);

        Setting::put(['translations_version' => AutoTranslate::VERSION]);
        $this->fakeDeepL();
        $this->artisan('content:translate')->expectsOutput('5 field(s) translated.')->assertSuccessful();

        $this->assertSame(['title' => 'Judul lama', 'summary' => 'ID:Fast API'], array_intersect_key($project->fresh()->translations['id'], ['title' => 1, 'summary' => 1]));
        $this->assertSame('ID:Fast', Service::query()->sole()->translations['id']['short_description']);
        $this->assertSame('ID:Hello', Setting::translations()['id']['tagline']);

        $this->artisan('content:translate --force')->assertSuccessful();
        $this->assertSame('ID:Alpha', $project->fresh()->translations['id']['title']);
    }

    public function test_translations_made_by_an_older_version_are_redone_once(): void
    {
        // Indonesian text that the old version "translated" into Indonesian.
        $project = $this->project(['title' => 'Aplikasi Kasir', 'summary' => null, 'description' => null]);
        $project->forceFill(['translations' => ['id' => ['title' => 'Aplikasi Kasir']]])->save();

        $this->fakeDeepL();
        $this->artisan('content:translate')->expectsOutput('1 field(s) translated.')->assertSuccessful();
        $this->assertSame(['en' => ['title' => 'EN:Aplikasi Kasir']], $project->fresh()->translations);
        $this->assertSame(AutoTranslate::VERSION, (int) Setting::get('translations_version'));

        $this->artisan('content:translate')->expectsOutput('0 field(s) translated.')->assertSuccessful();
    }
}
