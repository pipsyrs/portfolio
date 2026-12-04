<?php

namespace App\Livewire\MasterData;

use App\Models\InfraTool;
use Livewire\Attributes\Title;

#[Title('Infra & Tools')]
class InfraTools extends MasterDataPage
{
    protected function model(): string
    {
        return InfraTool::class;
    }

    protected function entity(): string
    {
        return 'Infra tool';
    }

    public function render()
    {
        return view('livewire.master-data.infra-tools', [
            'items' => $this->searchQuery()->paginate(12),
            'hasAny' => InfraTool::query()->exists(),
        ]);
    }
}
