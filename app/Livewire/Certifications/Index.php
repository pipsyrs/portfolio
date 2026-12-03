<?php

namespace App\Livewire\Certifications;

use App\Livewire\Concerns\WithCrudModal;
use App\Livewire\Forms\CertificationForm;
use App\Models\Certification;
use App\Support\Uploads;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Title('Certifications')]
class Index extends Component
{
    use WithCrudModal, WithFileUploads, WithPagination;

    public CertificationForm $form;

    #[Url(except: '')]
    public string $search = '';

    public function mount(): void
    {
        if (request()->boolean('new')) {
            $this->create();
        }
    }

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

    public function updatedFormFile(): void
    {
        $this->form->validateOnly('file');
    }

    public function render()
    {
        $term = '%'.addcslashes(trim($this->search), '%_\\').'%';
        $current = $this->form->record;

        return view('livewire.certifications.index', [
            'certifications' => Certification::query()
                ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('name', 'like', $term)->orWhere('issuer', 'like', $term)->orWhere('credential_id', 'like', $term)))
                ->latest('issue_date')
                ->paginate(10),
            'hasAny' => Certification::query()->exists(),
            'filePreview' => $this->form->file?->isPreviewable() ? $this->form->file->temporaryUrl()
                : ($current?->file_path && ! str_ends_with($current->file_path, '.pdf') ? Uploads::url($current->file_path) : null),
            'fileName' => $this->form->file ? $this->form->file->getClientOriginalName()
                : ($current?->file_path && str_ends_with($current->file_path, '.pdf') ? 'certificate.pdf' : null),
        ]);
    }
}
