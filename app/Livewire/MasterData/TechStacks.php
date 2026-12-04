<?php

namespace App\Livewire\MasterData;

use App\Models\TechStack;
use Livewire\Attributes\Title;

#[Title('Tech Stack')]
class TechStacks extends MasterDataPage
{
    protected function model(): string
    {
        return TechStack::class;
    }

    protected function entity(): string
    {
        return 'Tech stack';
    }

    public function render()
    {
        return view('livewire.master-data.tech-stacks', [
            'items' => $this->searchQuery()->paginate(12),
            'hasAny' => TechStack::query()->exists(),
        ]);
    }
}
