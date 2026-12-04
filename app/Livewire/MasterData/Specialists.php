<?php

namespace App\Livewire\MasterData;

use App\Models\Specialist;
use Livewire\Attributes\Title;

#[Title('Specialist')]
class Specialists extends MasterDataPage
{
    protected function model(): string
    {
        return Specialist::class;
    }

    protected function entity(): string
    {
        return 'Specialist';
    }

    public function render()
    {
        return view('livewire.master-data.specialists', [
            'items' => $this->searchQuery()->paginate(12),
            'hasAny' => Specialist::query()->exists(),
        ]);
    }
}
