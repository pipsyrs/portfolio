<?php

namespace Tests\Feature;

use App\Livewire\Account\Index as Account;
use App\Livewire\Certifications\Edit as CertificationEdit;
use App\Livewire\MasterData\EditTechStack;
use App\Livewire\Profile\Edit as ProfileEdit;
use App\Livewire\Projects\Edit as ProjectEdit;
use App\Livewire\Settings\Index as Settings;
use App\Models\Certification;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Setting;
use App\Models\TechStack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/** Every file field behaves the same: uploads and removals take effect only when the form is saved. */
class FileUploadsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
    }

    private function stored(string $dir = 'projects', string $name = 'a.png'): string
    {
        return UploadedFile::fake()->image($name)->store($dir, 'public');
    }

    private function project(int $images = 0): Project
    {
        $project = Project::query()->create(['title' => 'Alpha', 'slug' => 'alpha', 'status' => 'draft', 'category' => 'api',
            'thumbnail_path' => $this->stored()]);
        for ($i = 1; $i <= $images; $i++) {
            $project->images()->create(['path' => $this->stored('projects/gallery', "g{$i}.png"), 'sort_order' => $i]);
        }

        return $project->fresh();
    }

    public function test_unsaved_uploads_can_be_discarded(): void
    {
        // Regression: the gallery's remove button used Livewire's reserved removeUpload name (500 "Property [$8] not found").
        Livewire::test(ProjectEdit::class)
            ->set('form.gallery', [UploadedFile::fake()->image('one.png'), UploadedFile::fake()->image('two.png')])
            ->set('form.thumbnail', UploadedFile::fake()->image('thumb.png'))
            ->assertSee('New · not saved')
            ->call('discardGalleryUpload', 0)->assertHasNoErrors()->assertCount('form.gallery', 1)
            ->call('removeFile', 'thumbnail')->assertHasNoErrors()->assertSet('form.thumbnail', null)
            ->call('removeFile', 'unknown')->assertNotFound();
    }

    public function test_removing_stored_project_files_waits_for_save(): void
    {
        $project = $this->project(images: 2);
        [$first, $second] = $project->images->all();
        $thumbnail = $project->thumbnail_path;

        $page = Livewire::test(ProjectEdit::class, ['project' => $project])
            ->call('removeFile', 'thumbnail')->call('removeImage', $first->id)->call('removeImage', $second->id)
            ->assertSee('Removed on save')
            ->call('restoreImage', $second->id);

        // Nothing changes until the save.
        Storage::disk('public')->assertExists([$thumbnail, $first->path]);
        $this->assertSame($thumbnail, $project->fresh()->thumbnail_path);
        $this->assertCount(2, $project->images()->get());

        $page->call('save')->assertHasNoErrors();

        Storage::disk('public')->assertMissing([$thumbnail, $first->path]);
        Storage::disk('public')->assertExists($second->path);
        $this->assertNull($project->fresh()->thumbnail_path);
        $this->assertSame([$second->id], $project->images()->pluck('id')->all());
    }

    public function test_leaving_without_saving_keeps_every_file(): void
    {
        $project = $this->project(images: 1);
        $image = $project->images->first();

        Livewire::test(ProjectEdit::class, ['project' => $project])->call('removeFile', 'thumbnail')->call('removeImage', $image->id);

        Livewire::test(ProjectEdit::class, ['project' => $project->fresh()])->assertSet('removedFiles', [])->assertDontSee('Removed on save');
        Storage::disk('public')->assertExists([$project->thumbnail_path, $image->path]);
    }

    public function test_a_replaced_file_is_deleted_only_when_the_save_succeeds(): void
    {
        $project = $this->project();
        $old = $project->thumbnail_path;

        $page = Livewire::test(ProjectEdit::class, ['project' => $project])
            ->set('form.thumbnail', UploadedFile::fake()->image('new.png'))
            ->set('form.title', '')->call('save')->assertHasErrors('form.title');
        Storage::disk('public')->assertExists($old);
        $this->assertCount(1, Storage::disk('public')->allFiles('projects'));

        $page->set('form.title', 'Alpha')->call('save')->assertHasNoErrors();
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($project->fresh()->thumbnail_path);
    }

    public function test_gallery_is_limited_and_the_dropzone_disabled_when_full(): void
    {
        $project = $this->project(images: 7);
        $files = fn (int $n) => array_map(fn ($i) => UploadedFile::fake()->image("n{$i}.png"), range(1, $n));

        $page = Livewire::test(ProjectEdit::class, ['project' => $project])
            ->assertSee('7/8 used')
            ->set('form.gallery', $files(3))
            ->assertHasErrors('form.gallery')->assertCount('form.gallery', 1)
            ->assertSee('Gallery is full (8/8)');

        // A removed image frees a slot; restoring it while full is refused.
        $image = $project->images->first();
        $page->call('removeImage', $image->id)->assertSee('7/8 used')
            ->call('discardGalleryUpload', 0)->set('form.gallery', $files(2))->assertCount('form.gallery', 2)->assertHasNoErrors()
            ->call('restoreImage', $image->id)->assertHasErrors('form.gallery')->assertSet('removedImages', [$image->id])
            ->call('save')->assertHasNoErrors();

        $this->assertCount(8, $project->images()->get());
    }

    public function test_file_state_cannot_be_forged_from_the_browser(): void
    {
        $project = $this->project();
        $other = Project::query()->create(['title' => 'Beta', 'slug' => 'beta', 'status' => 'draft', 'category' => 'api', 'is_featured' => false]);
        $foreign = $other->images()->create(['path' => $this->stored('projects/gallery'), 'sort_order' => 1]);

        Livewire::test(ProjectEdit::class, ['project' => $project])->call('removeImage', $foreign->id)->assertNotFound();
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(ProjectEdit::class, ['project' => $project])->set('removedImages', [$foreign->id]);
    }

    public function test_removed_files_list_is_locked(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(Settings::class)->set('removedFiles', ['logo']);
    }

    public function test_settings_profile_account_and_master_data_files_follow_the_same_flow(): void
    {
        $logo = $this->stored('site');
        Setting::put(['logo_path' => $logo]);
        Livewire::test(Settings::class)->call('removeFile', 'logo')->assertSee('Removed on save')
            ->call('restoreFile', 'logo')->call('removeFile', 'logo');
        Storage::disk('public')->assertExists($logo);
        $this->assertSame($logo, Setting::get('logo_path'));

        Livewire::test(Settings::class)->call('removeFile', 'logo')->call('save')->assertHasNoErrors();
        Storage::disk('public')->assertMissing($logo);
        $this->assertNull(Setting::get('logo_path'));

        $resume = UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')->store('profile', 'public');
        Profile::current()->fill(['full_name' => 'Jane', 'years_experience' => 3, 'resume_path' => $resume])->save();
        Livewire::test(ProfileEdit::class)->call('removeFile', 'resume')->call('cancel')->assertSet('removedFiles', [])
            ->call('removeFile', 'resume')->call('save')->assertHasNoErrors();
        Storage::disk('public')->assertMissing($resume);
        $this->assertNull(Profile::current()->resume_path);

        $avatar = $this->stored('avatars');
        auth()->user()->forceFill(['avatar_path' => $avatar])->save();
        Livewire::test(Account::class)->call('removeFile', 'avatar')->call('saveAccount')->assertHasNoErrors();
        Storage::disk('public')->assertMissing($avatar);

        $tech = TechStack::query()->create(['name' => 'Go', 'type' => 'language', 'logo_path' => $this->stored('logos')]);
        Livewire::test(EditTechStack::class, ['techStack' => $tech])->call('removeFile', 'logo')->call('save')->assertHasNoErrors();
        $this->assertNull($tech->fresh()->logo_path);

        $pdf = UploadedFile::fake()->create('c.pdf', 10, 'application/pdf')->store('certifications', 'public');
        $certification = Certification::query()->create(['name' => 'Cert', 'issuer' => 'LSP', 'issue_date' => '2024-01-01', 'file_path' => $pdf]);
        Livewire::test(CertificationEdit::class, ['certification' => $certification])
            ->assertSee('certificate.pdf')->call('removeFile', 'file')->call('save')->assertHasNoErrors();
        Storage::disk('public')->assertMissing($pdf);
    }
}
