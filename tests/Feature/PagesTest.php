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

    public static function pages(): array
    {
        return collect(['', '/profile', '/careers', '/services', '/projects', '/projects?view=grid', '/projects/create',
            '/certifications', '/master-data/infra-tools', '/master-data/tech-stacks', '/master-data/specialists',
            '/settings', '/settings?tab=seo', '/settings?tab=appearance', '/settings?tab=integrations', '/account'])
            ->mapWithKeys(fn ($p) => ['/admin'.$p => ['/admin'.$p]])->all();
    }

    #[DataProvider('pages')]
    public function test_page_renders_for_authenticated_user(string $uri): void
    {
        $this->seed(PortfolioContentSeeder::class);
        $this->actingAs(User::factory()->create())->get($uri)->assertOk()->assertSee('<main', false);
    }

    #[DataProvider('pages')]
    public function test_page_renders_when_database_is_empty(string $uri): void
    {
        $this->actingAs(User::factory()->create())->get($uri)->assertOk();
    }

    #[DataProvider('pages')]
    public function test_page_requires_authentication(string $uri): void
    {
        $this->get($uri)->assertRedirect(route('login'));
    }

    public function test_project_edit_page_renders(): void
    {
        $this->seed(PortfolioContentSeeder::class);
        $project = Project::query()->first();

        $this->actingAs(User::factory()->create())->get(route('projects.edit', $project))
            ->assertOk()->assertSee($project->title);
    }

    public function test_robots_keeps_the_dashboard_out_of_search(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertDoesNotMatchRegularExpression('#^Disallow: /\s*$#m', $robots);
    }

    public function test_dashboard_is_noindex(): void
    {
        $this->get('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
