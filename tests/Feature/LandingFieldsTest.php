<?php

namespace Tests\Feature;

use App\Livewire\Certifications\Index as Certifications;
use App\Livewire\Profile\Edit as ProfileEdit;
use App\Livewire\Projects\Edit as ProjectEdit;
use App\Models\Certification;
use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use App\Support\PortfolioContent;
use Database\Seeders\LandingFieldsSeeder;
use Database\Seeders\PortfolioContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LandingFieldsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_profile_saves_availability_and_validates_stats(): void
    {
        Livewire::test(ProfileEdit::class)
            ->set('full_name', 'Jane Doe')
            ->set('stat_projects', 'lots')->set('stat_uptime', '<b>99</b>')->set('availability', str_repeat('a', 121))
            ->call('save')->assertHasErrors(['stat_projects', 'stat_uptime', 'availability'])
            ->set('stat_projects', '40+')->set('stat_clients', '1,200')->set('stat_uptime', '99.9%')
            ->set('availability', 'Available · Q1 2027')
            ->call('save')->assertHasNoErrors();

        $profile = Profile::current();
        $this->assertSame(['40+', '1,200', '99.9%', 'Available · Q1 2027'],
            [$profile->stat_projects, $profile->stat_clients, $profile->stat_uptime, $profile->availability]);

        Livewire::test(ProfileEdit::class)->set('stat_clients', '')->call('save')->assertHasNoErrors();
        $this->assertNull(Profile::current()->stat_clients);
    }

    public function test_project_role_is_saved_and_reloaded(): void
    {
        Livewire::test(ProjectEdit::class)
            ->set('form.title', 'Role App')->set('form.category', 'web_app')
            ->set('form.role', str_repeat('x', 121))->call('save')->assertHasErrors('form.role')
            ->set('form.role', 'Tech Lead')->call('save')->assertHasNoErrors();

        $project = Project::query()->sole();
        $this->assertSame('Tech Lead', $project->role);
        Livewire::test(ProjectEdit::class, ['project' => $project])->assertSet('form.role', 'Tech Lead');
    }

    public function test_certification_description_and_skills(): void
    {
        Livewire::test(Certifications::class)->call('create')
            ->set('form.name', 'AWS SAA')->set('form.issuer', 'AWS')->set('form.issue_date', '2024-01-01')->set('form.no_expiry', true)
            ->set('form.description', 'Cloud architecture.')
            ->set('form.skills', ' EC2,  S3 ,, ec2, IAM   roles ')
            ->call('save')->assertHasNoErrors();

        $cert = Certification::query()->sole();
        $this->assertSame('Cloud architecture.', $cert->description);
        $this->assertSame(['EC2', 'S3', 'IAM roles'], $cert->skills);

        Livewire::test(Certifications::class)->call('edit', $cert->id)
            ->assertSet('form.skills', 'EC2, S3, IAM roles')
            ->set('form.skills', '')->set('form.description', '')->call('save')->assertHasNoErrors();
        $this->assertNull($cert->fresh()->skills);
        $this->assertNull($cert->fresh()->description);
    }

    public function test_content_exposes_the_new_fields(): void
    {
        $this->seed([PortfolioContentSeeder::class, LandingFieldsSeeder::class]);
        $content = PortfolioContent::portfolio();

        $this->assertSame('Available for freelance · Q1 2027', $content['profile']['availability']);
        $this->assertSame(['projects' => '40+', 'clients' => '25', 'uptime' => '99.9%'], $content['profile']['stats']);
        $this->assertSame('OOP', $content['certifications'][0]['skills'][1]);
        $this->assertArrayHasKey('role', $content['projects'][0]);
        $this->assertArrayHasKey('description', $content['certifications'][0]);
    }

    public function test_landing_fields_seeder_only_fills_empty_values(): void
    {
        $this->seed(PortfolioContentSeeder::class);
        Profile::current()->update(['stat_clients' => '99']);
        Project::query()->where('slug', 'kknt')->update(['role' => 'Tech Lead']);

        $this->seed(LandingFieldsSeeder::class);
        $this->seed(LandingFieldsSeeder::class);

        $profile = Profile::current();
        $this->assertSame('99', $profile->stat_clients);
        $this->assertSame('40+', $profile->stat_projects);
        $this->assertSame('Tech Lead', Project::query()->where('slug', 'kknt')->value('role'));
        $this->assertSame('Frontend Developer', Project::query()->where('slug', 'kopi-sawah')->value('role'));
    }
}
