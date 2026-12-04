<?php

namespace App\Livewire\Certifications;

use App\Livewire\Forms\CertificationForm;
use App\Livewire\RecordPage;
use App\Models\Certification;

class Edit extends RecordPage
{
    protected const ENTITY = 'Certification';

    protected const INDEX_ROUTE = 'certifications';

    protected const EDIT_ROUTE = 'certifications.edit';

    public CertificationForm $form;

    public function mount(?Certification $certification = null): void
    {
        $this->open($certification);
    }

    public function updatedFormFile(): void
    {
        $this->form->validateOnly('file');
    }

    public function render()
    {
        $file = $this->form->file;
        $stored = $this->form->record?->file_path;
        $storedPdf = $stored && str_ends_with($stored, '.pdf');

        return $this->page('livewire.certifications.edit', [
            'filePreview' => $file || ! $storedPdf ? $this->preview($file, $stored) : null,
            'fileName' => $file ? $file->getClientOriginalName() : ($storedPdf ? 'certificate.pdf' : null),
        ]);
    }
}
