<?php

namespace App\Livewire\Careers;

use App\Enums\EmploymentType;
use App\Livewire\Concerns\WithCrudModal;
use App\Livewire\Forms\CareerForm;
use App\Models\Career;
use App\Support\Options;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Careers')]
class Index extends Component
{
    use WithCrudModal, WithPagination;

    public CareerForm $form;

    #[Url(except: '')]
    public string $search = '';

    protected function model(): string
    {
        return Career::class;
    }

    protected function entity(): string
    {
        return 'Career';
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $term = '%'.addcslashes(trim($this->search), '%_\\').'%';

        return view('livewire.careers.index', [
            'careers' => Career::query()
                ->with('techStacks:id,name')
                ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('company', 'like', $term)->orWhere('position', 'like', $term)))
                ->orderByDesc('is_current')->orderByDesc('start_date')
                ->paginate(10),
            'hasAny' => Career::query()->exists(),
            'typeOptions' => EmploymentType::options(),
            'techOptions' => Options::techStacks(),
        ]);
    }
}
