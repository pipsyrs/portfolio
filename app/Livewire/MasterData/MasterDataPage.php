<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\WithConfirmDelete;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Shared list behaviour (search, pagination, delete) for the Master Data pages. */
abstract class MasterDataPage extends Component
{
    use WithConfirmDelete, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    protected function searchQuery(): Builder
    {
        $query = $this->model()::query()->orderBy('name');
        $term = trim($this->search);

        return $query->when($term !== '', fn ($q) => $q->where('name', 'like', '%'.addcslashes($term, '%_\\').'%'));
    }
}
