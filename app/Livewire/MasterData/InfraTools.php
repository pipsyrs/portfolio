<?php

namespace App\Livewire\MasterData;

use App\Enums\InfraCategory;
use App\Livewire\Forms\InfraToolForm;
use App\Models\InfraTool;
use Livewire\Attributes\Title;

#[Title('Infra & Tools')]
class InfraTools extends MasterDataPage
{
    public InfraToolForm $form;

    protected function model(): string
    {
        return InfraTool::class;
    }

    protected function entity(): string
    {
        return 'Infra tool';
    }

    public function updatedFormLogo(): void
    {
        $this->form->validateOnly('logo');
    }

    public function render()
    {
        return view('livewire.master-data.infra-tools', [
            'items' => $this->searchQuery()->paginate(12),
            'hasAny' => InfraTool::query()->exists(),
            'categoryOptions' => InfraCategory::options(),
            'logoPreview' => $this->logoPreview(),
        ]);
    }
}
