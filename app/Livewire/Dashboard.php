<?php

namespace App\Livewire;

use App\Enums\ProjectCategory;
use App\Models\Activity;
use App\Models\Certification;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Service;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render()
    {
        $profile = Profile::current();
        $hour = (int) now()->format('G');

        $byCategory = Project::query()->selectRaw('category, count(*) as total')->groupBy('category')
            ->pluck('total', 'category');
        $categories = collect(ProjectCategory::cases())
            ->map(fn ($c) => ['label' => $c->label(), 'total' => (int) ($byCategory[$c->value] ?? 0)])
            ->sortByDesc('total')->values();

        return view('livewire.dashboard', [
            'greeting' => $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening'),
            'name' => strtok(auth()->user()->name, ' '),
            'stats' => [
                'projects' => Project::query()->count(),
                'published' => Project::query()->where('status', 'published')->count(),
                'services' => Service::query()->count(),
                'activeServices' => Service::query()->where('is_active', true)->count(),
                'certifications' => Certification::query()->count(),
                'expiring' => Certification::query()->whereBetween('expiry_date', [now(), now()->addMonths(3)])->count(),
                'years' => $profile->years_experience,
            ],
            'profile' => $profile,
            'categories' => $categories,
            'recentProjects' => Project::query()->latest('updated_at')->limit(5)->get(),
            'activities' => Activity::query()->latest('created_at')->limit(6)->get(),
        ]);
    }
}
