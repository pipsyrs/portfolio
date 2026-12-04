<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Database\Seeders\PortfolioContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    /** Paths under the dashboard prefix; tests resolve the prefix from route('dashboard'). */
    public static function pages(): array
    {
        return collect(['', '/profile', '/careers', '/services', '/projects', '/projects?view=grid', '/projects/create',
            '/certifications', '/master-data/infra-tools', '/master-data/tech-stacks', '/master-data/specialists',
            '/settings', '/settings?tab=seo', '/settings?tab=appearance', '/settings?tab=integrations', '/account'])
            ->mapWithKeys(fn ($p) => [($p ?: '/') => [$p]])->all();
    }

    #[DataProvider('pages')]
    public function test_page_renders_for_authenticated_user(string $path): void
    {
        $this->seed(PortfolioContentSeeder::class);
        $this->actingAs(User::factory()->create())->get(route('dashboard').$path)->assertOk()->assertSee('<main', false);
    }

    #[DataProvider('pages')]
    public function test_page_renders_when_database_is_empty(string $path): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard').$path)->assertOk();
    }

    #[DataProvider('pages')]
    public function test_page_requires_authentication(string $path): void
    {
        $this->get(route('dashboard').$path)->assertRedirect(route('login'));
    }

    public function test_project_edit_page_renders(): void
    {
        $this->seed(PortfolioContentSeeder::class);
        $project = Project::query()->first();

        $this->actingAs(User::factory()->create())->get(route('projects.edit', $project))
            ->assertOk()->assertSee($project->title);
    }

    public function test_robots_points_at_a_decoy_and_never_reveals_the_dashboard(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringNotContainsString(parse_url(route('dashboard'), PHP_URL_PATH), $robots);
        $this->assertDoesNotMatchRegularExpression('#^Disallow: /\s*$#m', $robots);

        $this->get('/admin')->assertNotFound();
        $this->get('/admin/login')->assertNotFound();
    }

    public function test_dashboard_is_noindex(): void
    {
        $this->get(route('login'))->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
