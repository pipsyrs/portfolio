<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\WithCrudModal;
use App\Support\Uploads;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/** Shared list + modal behaviour for the Master Data pages. */
abstract class MasterDataPage extends Component
{
    use WithCrudModal, WithFileUploads, WithPagination;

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

    protected function logoPreview(): ?string
    {
        if ($this->form->logo?->isPreviewable()) {
            return $this->form->logo->temporaryUrl();
        }

        return Uploads::url($this->form->record?->logo_path);
    }
}
