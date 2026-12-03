<?php

namespace Tests\Feature;

use App\Livewire\Account\Index as Account;
use App\Livewire\Careers\Index as Careers;
use App\Livewire\Certifications\Index as Certifications;
use App\Livewire\GlobalSearch;
use App\Livewire\MasterData\TechStacks;
use App\Livewire\Profile\Edit as ProfileEdit;
use App\Livewire\Projects\Edit as ProjectEdit;
use App\Livewire\Projects\Index as Projects;
use App\Livewire\Services\Index as Services;
use App\Livewire\Settings\Index as Settings;
use App\Models\Activity;
use App\Models\Career;
use App\Models\Certification;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TechStack;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->user = User::factory()->create(['password' => 'Secret-Password-1']);
        $this->actingAs($this->user);
    }

    public function test_career_crud_with_validation_and_activity_log(): void
    {
        $tech = TechStack::query()->create(['name' => 'Laravel', 'type' => 'framework', 'color' => '#FF2D20']);

        Livewire::test(Careers::class)
            ->call('create')->assertSet('showForm', true)
            ->call('save')->assertHasErrors(['form.company', 'form.position', 'form.start_date'])
            ->set('form.company', 'Acme')->set('form.position', 'Engineer')
            ->set('form.employment_type', 'full_time')->set('form.start_date', '2024-01-01')
            ->set('form.end_date', '2023-01-01')
            ->call('save')->assertHasErrors('form.end_date')
            ->set('form.is_current', true)->set('form.tech_stack_ids', [$tech->id])
            ->call('save')->assertHasNoErrors()->assertSet('showForm', false)->assertDispatched('toast');

        $career = Career::query()->sole();
        $this->assertNull($career->end_date);
        $this->assertSame([$tech->id], $career->techStacks->pluck('id')->all());
        $this->assertSame('created', Activity::query()->latest('id')->value('event'));

        Livewire::test(Careers::class)->call('confirmDelete', $career->id)->call('delete');
        $this->assertModelMissing($career);
    }

    public function test_career_rejects_unknown_tech_stack_ids(): void
    {
        Livewire::test(Careers::class)->call('create')
            ->set('form.company', 'Acme')->set('form.position', 'Engineer')
            ->set('form.employment_type', 'full_time')->set('form.start_date', '2024-01-01')->set('form.is_current', true)
            ->set('form.tech_stack_ids', [999])
            ->call('save')->assertHasErrors('form.tech_stack_ids.0');
    }

    public function test_locked_record_cannot_be_swapped_from_the_client(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(Careers::class)->set('deletingId', 1);
    }

    public function test_service_toggle_and_icon_whitelist(): void
    {
        $component = Livewire::test(Services::class)->call('create')
            ->set('form.title', 'APIs')->set('form.short_description', 'Fast APIs')->set('form.icon', 'not-an-icon')
            ->call('save')->assertHasErrors('form.icon')
            ->set('form.icon', 'database')->call('save')->assertHasNoErrors();

        $service = Service::query()->sole();
        $this->assertTrue($service->is_active);
        $component->call('toggleActive', $service->id);
        $this->assertFalse($service->fresh()->is_active);
    }

    public function test_project_create_generates_slug_and_rejects_duplicates_and_unsafe_urls(): void
    {
        Livewire::test(ProjectEdit::class)
            ->set('form.title', 'My New App')->assertSet('form.slug', 'my-new-app')
            ->set('form.category', 'web_app')->set('form.status', 'published')
            ->set('form.description', "Hello <script>alert(1)</script>\n\n[x](javascript:alert(1))")
            ->set('form.live_url', 'javascript:alert(1)')
            ->call('save')->assertHasErrors('form.live_url')
            ->set('form.live_url', 'https://example.com')
            ->set('form.thumbnail', UploadedFile::fake()->image('thumb.png', 1200, 800))
            ->call('save')->assertHasNoErrors();

        $project = Project::query()->sole();
        $this->assertSame('my-new-app', $project->slug);
        $this->assertNotNull($project->published_at);
        $this->assertStringEndsWith('.webp', $project->thumbnail_path);
        Storage::disk('public')->assertExists($project->thumbnail_path);

        $html = $project->descriptionHtml();
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);

        Livewire::test(ProjectEdit::class)
            ->set('form.title', 'My New App')->set('form.category', 'web_app')
            ->call('save')->assertHasErrors('form.slug');
    }

    public function test_project_upload_rejects_svg_and_oversized_files(): void
    {
        Livewire::test(ProjectEdit::class)
            ->set('form.thumbnail', UploadedFile::fake()->create('x.svg', 2, 'image/svg+xml'))
            ->assertHasErrors('form.thumbnail')
            ->set('form.thumbnail', UploadedFile::fake()->image('big.jpg')->size(3000))
            ->assertHasErrors('form.thumbnail');
    }

    public function test_project_delete_removes_files_and_filters_work(): void
    {
        $path = UploadedFile::fake()->image('t.png')->store('projects', 'public');
        $project = Project::query()->create(['title' => 'Alpha', 'slug' => 'alpha', 'status' => 'draft', 'category' => 'api', 'thumbnail_path' => $path]);
        Project::query()->create(['title' => 'Beta', 'slug' => 'beta', 'status' => 'published', 'category' => 'web_app']);

        Livewire::test(Projects::class)
            ->set('status', 'draft')->assertSee('Alpha')->assertDontSee('Beta')
            ->set('status', '')->set('search', '100%_')->assertDontSee('Alpha')
            ->call('confirmDelete', $project->id)->call('delete');

        $this->assertModelMissing($project);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_certification_expiry_rules(): void
    {
        Livewire::test(Certifications::class)->call('create')
            ->set('form.name', 'AWS SAA')->set('form.issuer', 'AWS')
            ->set('form.issue_date', '2024-01-01')->set('form.expiry_date', '2023-01-01')
            ->call('save')->assertHasErrors('form.expiry_date')
            ->set('form.no_expiry', true)->call('save')->assertHasNoErrors();

        $this->assertNull(Certification::query()->sole()->expiry_date);
    }

    public function test_tech_stack_unique_name_and_color_format(): void
    {
        TechStack::query()->create(['name' => 'PHP', 'type' => 'language', 'color' => '#777BB4']);

        Livewire::test(TechStacks::class)->call('create')
            ->set('form.name', 'PHP')->set('form.type', 'language')->set('form.color', 'red;}')
            ->call('save')->assertHasErrors(['form.name', 'form.color']);
    }

    public function test_profile_update_validates_and_saves(): void
    {
        Livewire::test(ProfileEdit::class)
            ->set('full_name', '')->set('github_url', 'not a url')->set('bio', str_repeat('a', 501))
            ->call('save')->assertHasErrors(['full_name', 'github_url', 'bio'])
            ->set('full_name', 'Jane Doe')->set('github_url', 'https://github.com/jane')->set('bio', 'Hi')
            ->set('resume', UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'))
            ->call('save')->assertHasNoErrors()->assertDispatched('toast', message: 'Profile updated');

        $profile = Profile::current();
        $this->assertSame('Jane Doe', $profile->full_name);
        Storage::disk('public')->assertExists($profile->resume_path);
    }

    public function test_settings_validate_accent_and_analytics_id(): void
    {
        Livewire::test(Settings::class)
            ->set('accent_color', '#123;}body{')->set('ga_id', '<script>')
            ->call('save')->assertHasErrors(['accent_color', 'ga_id'])->assertSet('tab', 'appearance')
            ->set('accent_color', '#0891b2')->set('ga_id', 'G-ABC123XYZ')
            ->call('save')->assertHasNoErrors();

        $this->assertSame('#0891B2', Setting::get('accent_color'));
        $this->assertSame('G-ABC123XYZ', Setting::get('ga_id'));
        $this->get('/admin')->assertSee('--accent', false);
    }

    public function test_settings_tab_from_query_is_whitelisted(): void
    {
        Livewire::withQueryParams(['tab' => '../../etc'])->test(Settings::class)->assertSet('tab', 'general');
    }

    public function test_password_change_requires_current_password_and_strong_new_password(): void
    {
        Livewire::test(Account::class)
            ->set('current_password', 'wrong')->set('password', 'weak')->set('password_confirmation', 'weak')
            ->call('updatePassword')->assertHasErrors(['current_password', 'password'])
            ->set('current_password', 'Secret-Password-1')
            ->set('password', 'New-Strong-Pass-2')->set('password_confirmation', 'New-Strong-Pass-2')
            ->call('updatePassword')->assertHasNoErrors();

        $this->assertTrue(Hash::check('New-Strong-Pass-2', $this->user->fresh()->password));
    }

    public function test_two_factor_can_be_enabled_and_disabled(): void
    {
        $component = Livewire::test(Account::class)->call('startTwoFactor')->assertSet('settingUpTwoFactor', true);
        $secret = session('account.two_factor_setup');

        $component->set('two_factor_code', '000000')->call('confirmTwoFactor')->assertHasErrors('two_factor_code');
        $component->set('two_factor_code', Totp::at($secret, intdiv(time(), 30)))->call('confirmTwoFactor')->assertHasNoErrors();
        $this->assertTrue($this->user->fresh()->hasTwoFactor());

        $component->set('confirm_password', 'wrong')->call('disableTwoFactor')->assertHasErrors('confirm_password')
            ->set('confirm_password', 'Secret-Password-1')->call('disableTwoFactor')->assertHasNoErrors();
        $this->assertFalse($this->user->fresh()->hasTwoFactor());
    }

    public function test_session_revocation_is_scoped_to_the_current_user(): void
    {
        $other = User::factory()->create();
        DB::table('sessions')->insert([
            ['id' => 'mine', 'user_id' => $this->user->id, 'ip_address' => '1.1.1.1', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()],
            ['id' => 'theirs', 'user_id' => $other->id, 'ip_address' => '2.2.2.2', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()],
        ]);

        Livewire::test(Account::class)->call('revokeSession', 'theirs')->call('revokeSession', 'mine');

        $this->assertDatabaseHas('sessions', ['id' => 'theirs']);
        $this->assertDatabaseMissing('sessions', ['id' => 'mine']);
    }

    public function test_account_deletion_requires_password(): void
    {
        Livewire::test(Account::class)
            ->set('confirm_password', 'wrong')->call('deleteAccount')->assertHasErrors('confirm_password')
            ->set('confirm_password', 'Secret-Password-1')->call('deleteAccount')->assertRedirect(route('login'));

        $this->assertModelMissing($this->user);
        $this->assertGuest();
    }

    public function test_global_search_finds_content_and_escapes_wildcards(): void
    {
        Project::query()->create(['title' => 'Kopi Sawah', 'slug' => 'kopi', 'status' => 'draft', 'category' => 'landing_page']);

        Livewire::test(GlobalSearch::class)
            ->set('query', 'k')->assertDontSee('Kopi Sawah')
            ->set('query', 'kopi')->assertSee('Kopi Sawah')
            ->set('query', '%%')->assertDontSee('Kopi Sawah');
    }

    public function test_temporary_uploads_are_stored_on_a_private_disk(): void
    {
        $this->assertSame('local', config('livewire.temporary_file_upload.disk'));
        $this->assertNotSame('public', config('filesystems.disks.local.visibility'));
        $this->assertStringNotContainsString(storage_path('app/public'), config('filesystems.disks.local.root'));
    }
}
