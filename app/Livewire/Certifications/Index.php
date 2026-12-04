<?php

namespace App\Livewire\Certifications;

use App\Livewire\Concerns\WithConfirmDelete;
use App\Models\Certification;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Certifications')]
class Index extends Component
{
    use WithConfirmDelete, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    protected function model(): string
    {
        return Certification::class;
    }

    protected function entity(): string
    {
        return 'Certification';
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $term = '%'.addcslashes(trim($this->search), '%_\\').'%';

        return view('livewire.certifications.index', [
            'certifications' => Certification::query()
                ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('name', 'like', $term)->orWhere('issuer', 'like', $term)->orWhere('credential_id', 'like', $term)))
                ->latest('issue_date')
                ->paginate(10),
            'hasAny' => Certification::query()->exists(),
        ]);
    }
}
