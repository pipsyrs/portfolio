<?php

namespace App\Livewire;

use App\Models\Career;
use App\Models\Certification;
use App\Models\Project;
use App\Models\Service;
use App\Models\TechStack;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $query = '';

    /** @return list<array{group: string, icon: string, label: string, caption: string, url: string}> */
    private function results(): array
    {
        $term = trim($this->query);
        if (mb_strlen($term) < 2) {
            return [];
        }
        $like = '%'.addcslashes(mb_substr($term, 0, 80), '%_\\').'%';

        $groups = [
            ['Projects', 'folder', Project::query()->where('title', 'like', $like)->limit(4)->get(),
                fn ($p) => [$p->title, $p->category->label(), route('projects.edit', $p)]],
            ['Services', 'layers', Service::query()->where('title', 'like', $like)->limit(3)->get(),
                fn ($s) => [$s->title, $s->is_active ? 'Active' : 'Inactive', route('services')]],
            ['Careers', 'briefcase', Career::query()->where(fn ($q) => $q->where('position', 'like', $like)->orWhere('company', 'like', $like))->limit(3)->get(),
                fn ($c) => [$c->position, $c->company, route('careers', ['search' => $c->company])]],
            ['Certifications', 'award', Certification::query()->where('name', 'like', $like)->limit(3)->get(),
                fn ($c) => [$c->name, $c->issuer, route('certifications', ['search' => $c->name])]],
            ['Tech Stack', 'code', TechStack::query()->where('name', 'like', $like)->limit(3)->get(),
                fn ($t) => [$t->name, $t->type->label(), route('master.tech', ['search' => $t->name])]],
        ];

        $results = [];
        foreach ($groups as [$group, $icon, $items, $map]) {
            foreach ($items as $item) {
                [$label, $caption, $url] = $map($item);
                $results[] = compact('group', 'icon', 'label', 'caption', 'url');
            }
        }

        return $results;
    }

    public function render()
    {
        return view('livewire.global-search', ['results' => $this->results()]);
    }
}
