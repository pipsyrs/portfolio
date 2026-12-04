<?php

namespace App\Livewire\Services;

use App\Livewire\Forms\ServiceForm;
use App\Livewire\RecordPage;
use App\Models\Service;
use App\Support\Options;

class Edit extends RecordPage
{
    protected const ENTITY = 'Service';

    protected const TITLE_ATTRIBUTE = 'title';

    protected const INDEX_ROUTE = 'services';

    protected const EDIT_ROUTE = 'services.edit';

    public ServiceForm $form;

    public function mount(?Service $service = null): void
    {
        $this->open($service);
    }

    public function render()
    {
        return $this->page('livewire.services.edit', ['icons' => Options::icons()]);
    }
}
