<?php

namespace App\Livewire\MasterData;

use App\Enums\TechType;
use App\Livewire\Forms\TechStackForm;
use App\Models\TechStack;
use Livewire\Attributes\Title;

#[Title('Tech Stack')]
class TechStacks extends MasterDataPage
{
    public TechStackForm $form;

    protected function model(): string
    {
        return TechStack::class;
    }

    protected function entity(): string
    {
        return 'Tech stack';
    }

    public function updatedFormLogo(): void
    {
        $this->form->validateOnly('logo');
    }

    public function render()
    {
        return view('livewire.master-data.tech-stacks', [
            'items' => $this->searchQuery()->paginate(12),
            'hasAny' => TechStack::query()->exists(),
            'typeOptions' => TechType::options(),
            'logoPreview' => $this->logoPreview(),
        ]);
    }
}
