<?php

namespace App\Livewire\MasterData;

use App\Enums\TechType;
use App\Livewire\Forms\TechStackForm;
use App\Livewire\RecordPage;
use App\Models\TechStack;

class EditTechStack extends RecordPage
{
    protected const ENTITY = 'Tech stack';

    protected const INDEX_ROUTE = 'master.tech';

    protected const EDIT_ROUTE = 'master.tech.edit';

    public TechStackForm $form;

    public function mount(?TechStack $techStack = null): void
    {
        $this->open($techStack);
    }

    public function updatedFormLogo(): void
    {
        $this->form->validateOnly('logo');
    }

    protected function fileFields(): array
    {
        return ['logo' => ['model' => 'form.logo', 'stored' => $this->form->record?->logo_path]];
    }

    public function render()
    {
        return $this->page('livewire.master-data.tech-stack-edit', [
            'typeOptions' => TechType::options(),
        ]);
    }
}
