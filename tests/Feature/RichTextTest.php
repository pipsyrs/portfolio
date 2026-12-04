<?php

namespace Tests\Feature;

use App\Livewire\Careers\Edit as CareerEdit;
use App\Models\Career;
use App\Models\Specialist;
use App\Models\User;
use App\Support\RichText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RichTextTest extends TestCase
{
    use RefreshDatabase;

    public static function attacks(): array
    {
        return [
            'script' => ['<p>a</p><script>alert(1)</script>', ['<script', 'alert(1)']],
            'event handler' => ['<p onclick="alert(1)" onmouseover="x()">a</p>', ['onclick', 'onmouseover']],
            'img onerror' => ['<img src=x onerror=alert(1)><p>a</p>', ['<img', 'onerror']],
            'svg' => ['<svg onload=alert(1)><a xlink:href="javascript:alert(1)">x</a></svg><p>a</p>', ['<svg', 'javascript:']],
            'javascript link' => ['<p><a href="javascript:alert(1)">x</a></p>', ['javascript:']],
            'encoded javascript link' => ['<p><a href="jav&#x09;ascript:alert(1)">x</a></p>', ['ascript:']],
            'data link' => ['<p><a href="data:text/html;base64,PHNjcmlwdD4=">x</a></p>', ['data:']],
            'iframe' => ['<iframe src="https://evil.test"></iframe><p>a</p>', ['<iframe', 'evil.test']],
            'style injection' => ['<p style="background:url(https://evil.test/x)">a</p>', ['style=', 'evil.test']],
            'mixed style' => ['<p style="text-align:center;position:fixed">a</p>', ['style=', 'position']],
            'form' => ['<form action="https://evil.test"><input name="p"><button>Go</button></form><p>a</p>', ['<form', '<input', '<button']],
            'meta refresh' => ['<meta http-equiv="refresh" content="0;url=https://evil.test"><p>a</p>', ['<meta', 'evil.test']],
            'style tag' => ['<style>body{display:none}</style><p>a</p>', ['<style', 'display:none']],
        ];
    }

    /** @param  list<string>  $forbidden */
    #[DataProvider('attacks')]
    public function test_sanitizer_removes_dangerous_markup(string $html, array $forbidden): void
    {
        $clean = RichText::sanitize($html);

        foreach ($forbidden as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $clean);
        }
    }

    public function test_sanitizer_keeps_word_like_formatting(): void
    {
        $html = '<h2 style="text-align: center">Title</h2><p style="text-align: justify"><strong>b</strong> <em>i</em> <u>u</u> <s>s</s> <code>c</code></p>'
            .'<ul><li><p>one</p></li></ul><ol start="2"><li><p>two</p></li></ol><blockquote><p>q</p></blockquote><pre><code>x &lt; y</code></pre><hr>'
            .'<table><tbody><tr><th colspan="2" rowspan="1"><p>h</p></th></tr><tr><td colspan="1" rowspan="1"><p>c</p></td></tr></tbody></table>';
        $clean = RichText::sanitize($html);

        foreach (['<h2 style="text-align: center">', '<p style="text-align: justify">', '<strong>b</strong>', '<em>i</em>', '<u>u</u>', '<s>s</s>',
            '<code>c</code>', '<ul><li><p>one</p></li></ul>', '<ol start="2">', '<blockquote>', '<pre><code>x &lt; y</code></pre>', '<hr />',
            '<th colspan="2" rowspan="1">', '<td colspan="1" rowspan="1">'] as $kept) {
            $this->assertStringContainsString($kept, $clean);
        }
    }

    public function test_links_are_limited_and_hardened(): void
    {
        $clean = RichText::sanitize('<p><a href="https://example.com" target="_self" rel="opener">ok</a> <a href="/relative">rel</a></p>');

        $this->assertStringContainsString('<a href="https://example.com" rel="noopener noreferrer nofollow" target="_blank">ok</a>', $clean);
        $this->assertStringNotContainsString('/relative', $clean);
    }

    public function test_empty_editor_content_is_stored_as_null(): void
    {
        $this->assertSame('', RichText::sanitize('<p></p><p><br></p>'));
        $this->assertSame('A&B x y', RichText::toText('<p>A&amp;B</p><ul><li>x</li><li>y</li></ul>'));
    }

    public function test_models_sanitise_base_and_translated_fields_on_save(): void
    {
        $specialist = Specialist::query()->create(['name' => 'Security', 'icon' => 'shield', 'description' => '<p>ok</p><script>alert(1)</script>']);
        $specialist->setTranslation('id', ['name' => 'Keamanan', 'description' => '<p onclick="x()">aman</p><iframe src="https://evil.test"></iframe>'])->save();
        $specialist->refresh();

        $this->assertSame('<p>ok</p>', $specialist->description);
        $this->assertSame('<p>aman</p>', $specialist->translations['id']['description']);
        $this->assertSame('Keamanan', $specialist->translations['id']['name']);

        $specialist->update(['description' => '<p><br></p>']);
        $this->assertNull($specialist->fresh()->description);
    }

    public function test_dashboard_form_saves_sanitised_rich_text(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CareerEdit::class)
            ->set('form.company', 'Acme')->set('form.position', 'Engineer')
            ->set('form.start_date', '2024-01-01')->set('form.is_current', true)
            ->set('form.description', '<ul><li><p>Built <strong>things</strong></p></li></ul><img src=x onerror=alert(1)>')
            ->set('form.translations.description', '<p>Membangun <a href="javascript:alert(1)">x</a></p>')
            ->call('save')->assertHasNoErrors();

        $career = Career::query()->sole();
        $this->assertSame('<ul><li><p>Built <strong>things</strong></p></li></ul>', $career->description);
        $this->assertStringNotContainsString('javascript:', $career->translations['id']['description']);
        $this->get(route('careers.edit', $career))->assertOk()->assertSee('rich-toolbar', false);
    }

    public function test_migration_converts_legacy_text_once(): void
    {
        DB::table('careers')->insert(['company' => 'Acme', 'position' => 'Dev', 'employment_type' => 'full_time', 'start_date' => '2024-01-01',
            'is_current' => true, 'description' => "Shipped A\n- Shipped <b>B</b>", 'translations' => json_encode(['id' => ['description' => "Rilis A\nRilis B"]]),
            'created_at' => now(), 'updated_at' => now()]);
        DB::table('services')->insert(['title' => 'APIs', 'icon' => 'code', 'short_description' => 'Fast APIs.', 'description' => "Fast APIs.\n\nMonthly **retainer**",
            'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        $migration = require database_path('migrations/2026_12_04_000002_convert_descriptions_to_rich_text.php');
        $migration->up();
        $migration->up(); // already HTML: left as is

        $career = DB::table('careers')->first();
        $this->assertSame('<ul><li><p>Shipped A</p></li><li><p>Shipped &lt;b&gt;B&lt;/b&gt;</p></li></ul>', $career->description);
        $this->assertSame('<ul><li><p>Rilis A</p></li><li><p>Rilis B</p></li></ul>', json_decode($career->translations, true)['id']['description']);
        $this->assertSame('<p>Monthly <strong>retainer</strong></p>', DB::table('services')->value('description'));
    }
}
