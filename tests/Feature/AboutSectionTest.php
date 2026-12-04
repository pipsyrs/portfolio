<?php

namespace Tests\Feature;

use App\Livewire\Profile\Edit as ProfileEdit;
use App\Models\Profile;
use App\Models\User;
use Database\Seeders\LandingFieldsSeeder;
use Database\Seeders\PortfolioContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AboutSectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PortfolioContentSeeder::class, LandingFieldsSeeder::class]);
    }

    public function test_about_section_shows_story_paragraphs_facts_and_nav_link(): void
    {
        Profile::query()->first()->update(['about' => '<p>First paragraph.</p><p>Second <b>paragraph</b>.</p><script>alert(1)</script>']);

        $this->get('/')->assertOk()
            ->assertSee('id="about"', false)
            ->assertSee('href="'.url('/').'#about" class="nav-link"', false)
            ->assertSee('<p>First paragraph.</p><p>Second <b>paragraph</b>.</p>', false)
            ->assertDontSee('<script>alert(1)', false)
            ->assertSee('Based in')
            ->assertSee('6+ years');
    }

    public function test_about_falls_back_to_bio_and_is_translated(): void
    {
        $profile = Profile::query()->first();
        $profile->update(['about' => null]);
        $this->get('/')->assertSee('id="about"', false)->assertSee($profile->bio);

        $profile->update(['about' => 'English story.']);
        $profile->forceFill(['translations' => ['id' => ['about' => 'Cerita Indonesia.']]])->save();
        $this->get('/id')->assertSee('Cerita Indonesia.')->assertSee('Tentang saya')->assertSee('Berdomisili di');
    }

    public function test_about_is_hidden_when_there_is_no_story_or_bio(): void
    {
        Profile::query()->first()->update(['about' => null, 'bio' => null]);

        $this->get('/')->assertOk()->assertDontSee('id="about"', false)->assertDontSee('#about"', false);
    }

    public function test_profile_form_saves_about(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ProfileEdit::class)
            ->set('about', 'My longer story.')
            ->call('save')
            ->assertHasNoErrors();

        $profile = Profile::query()->first();
        $this->assertSame('My longer story.', $profile->about);
        // Without DeepL the other language shows the default-language text.
        $this->assertSame('My longer story.', $profile->translate('about', 'id'));

        Livewire::test(ProfileEdit::class)->set('about', str_repeat('a', 15001))->call('save')->assertHasErrors('about');
    }
}
