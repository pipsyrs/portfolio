<?php

namespace App\Livewire\Services;

use App\Livewire\Concerns\WithCrudModal;
use App\Livewire\Forms\ServiceForm;
use App\Models\Service;
use App\Support\Options;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Services')]
class Index extends Component
{
    use WithCrudModal;

    public ServiceForm $form;

    protected function model(): string
    {
        return Service::class;
    }

    protected function entity(): string
    {
        return 'Service';
    }

    public function toggleActive(int $id): void
    {
        $service = Service::query()->findOrFail($id);
        $service->update(['is_active' => ! $service->is_active]);
        $this->dispatch('toast', message: $service->title.($service->is_active ? ' is now active' : ' is now hidden'));
    }

    public function render()
    {
        return view('livewire.services.index', [
            'services' => Service::query()->orderBy('sort_order')->orderBy('id')->get(),
            'icons' => Options::icons(),
        ]);
    }
}
