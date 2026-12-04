<?php

namespace App\Livewire\Profile;

use App\Models\Profile;
use App\Support\Locales;
use App\Support\Uploads;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Personal Profile')]
class Edit extends Component
{
    use WithFileUploads;

    private const FIELDS = [
        'full_name', 'headline', 'bio', 'about', 'location', 'years_experience', 'availability',
        'stat_projects', 'stat_clients', 'stat_uptime', 'email', 'phone',
        'website', 'github_url', 'linkedin_url', 'instagram_url', 'x_url',
    ];

    public string $full_name = '';

    public string $headline = '';

    public string $bio = '';

    public string $about = '';

    public string $location = '';

    public int|string $years_experience = 0;

    public string $availability = '';

    public string $stat_projects = '';

    public string $stat_clients = '';

    public string $stat_uptime = '';

    public string $email = '';

    public string $phone = '';

    public string $website = '';

    public string $github_url = '';

    public string $linkedin_url = '';

    public string $instagram_url = '';

    public string $x_url = '';

    /** @var array<string, string> */
    public array $translations = [];

    public $avatar = null;

    public $resume = null;

    public function mount(): void
    {
        $this->fillFromProfile();
    }

    protected function rules(): array
    {
        $url = ['nullable', 'url:https,http', 'max:255'];

        $rules = [
            'full_name' => ['required', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:500'],
            'about' => ['nullable', 'string', 'max:15000'],
            'location' => ['nullable', 'string', 'max:120'],
            'years_experience' => ['required', 'integer', 'min:0', 'max:60'],
            'availability' => ['nullable', 'string', 'max:120'],
            // Short figures such as "40+", "25" or "99.9%".
            'stat_projects' => ['nullable', 'string', 'max:16', 'regex:/^[0-9][0-9.,]*\s?[%+]?$/'],
            'stat_clients' => ['nullable', 'string', 'max:16', 'regex:/^[0-9][0-9.,]*\s?[%+]?$/'],
            'stat_uptime' => ['nullable', 'string', 'max:16', 'regex:/^[0-9][0-9.,]*\s?[%+]?$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+()\-\s]{6,32}$/'],
            'website' => $url,
            'github_url' => $url,
            'linkedin_url' => $url,
            'instagram_url' => $url,
            'x_url' => $url,
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'resume' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ];

        return $rules + Profile::translationRules($rules);
    }

    protected function messages(): array
    {
        return ['stat_*.regex' => 'Use a short figure such as 40+, 25 or 99.9%.'];
    }

    protected function validationAttributes(): array
    {
        return [
            'full_name' => 'full name', 'years_experience' => 'years of experience',
            'stat_projects' => 'projects delivered', 'stat_clients' => 'clients', 'stat_uptime' => 'average uptime',
            'github_url' => 'GitHub URL', 'linkedin_url' => 'LinkedIn URL', 'instagram_url' => 'Instagram URL', 'x_url' => 'X URL',
        ];
    }

    public function updatedAvatar(): void
    {
        $this->validateOnly('avatar');
    }

    public function updatedResume(): void
    {
        $this->validateOnly('resume');
    }

    public function save(): void
    {
        $data = $this->validate();
        $profile = Profile::current();
        $profile->fill(collect($data)->only(self::FIELDS)->map(fn ($v) => $v === '' ? null : $v)->all());
        $profile->setTranslation(Locales::secondary(), $data['translations'] ?? []);

        if ($this->avatar) {
            $profile->avatar_path = Uploads::replace($profile->avatar_path, Uploads::image($this->avatar, 'profile', 640));
        }
        if ($this->resume) {
            $profile->resume_path = Uploads::replace($profile->resume_path, Uploads::file($this->resume, 'profile'));
        }
        $profile->save();

        $this->reset('avatar', 'resume');
        $this->dispatch('toast', message: 'Profile updated');
    }

    public function cancel(): void
    {
        $this->reset('avatar', 'resume');
        $this->resetValidation();
        $this->fillFromProfile();
    }

    public function removeResume(): void
    {
        if ($this->resume) {
            $this->resume = null;

            return;
        }
        $profile = Profile::current();
        if ($profile->exists && $profile->resume_path) {
            Uploads::delete($profile->resume_path);
            $profile->update(['resume_path' => null]);
            $this->dispatch('toast', message: 'Resume removed');
        }
    }

    private function fillFromProfile(): void
    {
        $profile = Profile::current();
        foreach (self::FIELDS as $field) {
            $this->{$field} = $profile->{$field} ?? ($field === 'years_experience' ? 0 : '');
        }
        $this->translations = $profile->translationValues(Locales::secondary());
    }

    public function render()
    {
        $profile = Profile::current();

        return view('livewire.profile.edit', [
            'avatarPreview' => $this->avatar?->isPreviewable() ? $this->avatar->temporaryUrl() : Uploads::url($profile->avatar_path),
            'resumeName' => $this->resume?->getClientOriginalName() ?? ($profile->resume_path ? basename($profile->resume_path) : null),
            'resumeUrl' => Uploads::url($profile->resume_path),
        ]);
    }
}
