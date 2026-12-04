<?php

namespace App\Livewire\Projects;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Livewire\Concerns\WithConfirmDelete;
use App\Models\Project;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Projects')]
class Index extends Component
{
    use WithConfirmDelete, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: 'table')]
    public string $view = 'table';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'category', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'category', 'status');
        $this->resetPage();
    }

    public function toggleFeatured(int $id): void
    {
        $project = Project::query()->findOrFail($id);
        $project->update(['is_featured' => ! $project->is_featured]);
    }

    protected function model(): string
    {
        return Project::class;
    }

    protected function entity(): string
    {
        return 'Project';
    }

    public function render()
    {
        $category = ProjectCategory::tryFrom($this->category);
        $status = ProjectStatus::tryFrom($this->status);

        return view('livewire.projects.index', [
            'projects' => Project::query()
                ->with('techStacks:id,name,color')
                ->search(trim($this->search))
                ->when($category, fn ($q) => $q->where('category', $category))
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest('updated_at')
                ->paginate($this->view === 'grid' ? 9 : 10),
            'hasAny' => Project::query()->exists(),
            'categoryOptions' => ProjectCategory::options(),
            'statusOptions' => ProjectStatus::options(),
        ]);
    }
}
