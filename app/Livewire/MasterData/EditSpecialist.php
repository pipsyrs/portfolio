<?php

namespace App\Livewire\MasterData;

use App\Livewire\Forms\SpecialistForm;
use App\Livewire\RecordPage;
use App\Models\Specialist;
use App\Support\Options;

class EditSpecialist extends RecordPage
{
    protected const ENTITY = 'Specialist';

    protected const INDEX_ROUTE = 'master.specialists';

    protected const EDIT_ROUTE = 'master.specialists.edit';

    public SpecialistForm $form;

    public function mount(?Specialist $specialist = null): void
    {
        $this->open($specialist);
    }

    public function render()
    {
        return $this->page('livewire.master-data.specialist-edit', ['icons' => Options::icons()]);
    }
}
