<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_page_renders_branded_not_found_page(): void
    {
        $this->get('/does-not-exist')->assertNotFound()
            ->assertSee('<html lang="en"', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('Page not found')
            ->assertSee('HTTP/1.1</span> <span class="s">404 Not Found', false)
            ->assertSee('data-back="'.url('/').'"', false);
    }

    public function test_localized_url_renders_error_in_that_language(): void
    {
        $this->get('/id/projects/does-not-exist')->assertNotFound()
            ->assertSee('<html lang="id"', false)
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('href="'.url('/id').'"', false);
    }

    public function test_status_codes_use_their_own_text_or_generic_fallback(): void
    {
        Route::get('/_test/{code}', fn (int $code) => abort($code));

        $this->get('/_test/403')->assertForbidden()->assertSee('Access denied');
        $this->get('/_test/503')->assertStatus(503)->assertSee('Under maintenance');
        $this->get('/_test/500')->assertStatus(500)->assertSee('Something went wrong');
        $this->get('/_test/418')->assertStatus(418)->assertSee('Request not allowed');
        $this->get('/_test/502')->assertStatus(502)->assertSee('Something went wrong');
    }

    public function test_requested_path_is_escaped(): void
    {
        $this->get('/%3Cscript%3Ealert(1)%3C%2Fscript%3E')->assertNotFound()
            ->assertDontSee('<script>alert(1)', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_json_requests_still_get_json_errors(): void
    {
        $this->getJson('/does-not-exist')->assertNotFound()->assertJsonStructure(['message']);
    }
}
