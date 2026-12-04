<?php

namespace App\Livewire\Careers;

use App\Enums\EmploymentType;
use App\Livewire\Forms\CareerForm;
use App\Livewire\RecordPage;
use App\Models\Career;
use App\Support\Options;

class Edit extends RecordPage
{
    protected const ENTITY = 'Career';

    protected const TITLE_ATTRIBUTE = 'position';

    protected const INDEX_ROUTE = 'careers';

    protected const EDIT_ROUTE = 'careers.edit';

    public CareerForm $form;

    public function mount(?Career $career = null): void
    {
        $this->open($career);
    }

    public function render()
    {
        return $this->page('livewire.careers.edit', [
            'typeOptions' => EmploymentType::options(),
            'techOptions' => Options::techStacks(),
        ]);
    }
}
