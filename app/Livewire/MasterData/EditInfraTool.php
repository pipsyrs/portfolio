<?php

namespace App\Livewire\MasterData;

use App\Enums\InfraCategory;
use App\Livewire\Forms\InfraToolForm;
use App\Livewire\RecordPage;
use App\Models\InfraTool;

class EditInfraTool extends RecordPage
{
    protected const ENTITY = 'Infra tool';

    protected const INDEX_ROUTE = 'master.infra';

    protected const EDIT_ROUTE = 'master.infra.edit';

    public InfraToolForm $form;

    public function mount(?InfraTool $infraTool = null): void
    {
        $this->open($infraTool);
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
        return $this->page('livewire.master-data.infra-tool-edit', [
            'categoryOptions' => InfraCategory::options(),
        ]);
    }
}
