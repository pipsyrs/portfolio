<?php

namespace App\Livewire\Profile;

use App\Livewire\Concerns\StagesFiles;
use App\Models\Profile;
use App\Support\Uploads;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Personal Profile')]
class Edit extends Component
{
    use StagesFiles, WithFileUploads;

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

    public $avatar = null;

    public $resume = null;

    private ?Profile $profileModel = null;

    public function mount(): void
    {
        $this->fillFromProfile();
    }

    protected function rules(): array
    {
        $url = ['nullable', 'url:https,http', 'max:255'];

        return [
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
        $profile = $this->profile();
        $profile->fill(collect($data)->only(self::FIELDS)->map(fn ($v) => $v === '' ? null : $v)->all());

        // One transaction: replaced or removed files are deleted only once the profile is saved.
        DB::transaction(function () use ($profile) {
            $profile->avatar_path = Uploads::sync($profile->avatar_path, $this->avatar, $this->removesFile('avatar'), fn ($file) => Uploads::image($file, 'profile', 640));
            $profile->resume_path = Uploads::sync($profile->resume_path, $this->resume, $this->removesFile('resume'), fn ($file) => Uploads::file($file, 'profile'));
            $profile->save();
        });

        $this->resetFiles();
        $this->dispatch('toast', message: 'Profile updated');
    }

    public function cancel(): void
    {
        $this->resetFiles();
        $this->resetValidation();
        $this->fillFromProfile();
    }

    protected function fileFields(): array
    {
        $profile = $this->profile();

        return [
            'avatar' => ['model' => 'avatar', 'stored' => $profile->avatar_path],
            'resume' => ['model' => 'resume', 'stored' => $profile->resume_path, 'label' => 'resume.pdf'],
        ];
    }

    /** Loaded once per request. */
    private function profile(): Profile
    {
        return $this->profileModel ??= Profile::current();
    }

    private function fillFromProfile(): void
    {
        $profile = $this->profile();
        foreach (self::FIELDS as $field) {
            $this->{$field} = $profile->{$field} ?? ($field === 'years_experience' ? 0 : '');
        }
    }

    public function render()
    {
        return view('livewire.profile.edit', ['files' => $this->fileStates()]);
    }
}
