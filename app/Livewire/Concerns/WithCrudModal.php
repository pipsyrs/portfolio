<?php

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

/**
 * Create/edit in a modal or drawer and delete behind a confirmation dialog.
 * The component declares a `$form` (RecordForm) and implements model() and entity().
 */
trait WithCrudModal
{
    public bool $showForm = false;

    public bool $confirmingDelete = false;

    #[Locked]
    public ?int $deletingId = null;

    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function entity(): string;

    public function create(): void
    {
        $this->resetValidation();
        $this->form->load(null);
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $this->form->load($this->model()::query()->findOrFail($id));
        $this->showForm = true;
    }

    public function save(): void
    {
        $isNew = $this->form->isNew();
        $this->form->save();
        $this->showForm = false;
        $this->dispatch('toast', message: $this->entity().($isNew ? ' added' : ' updated'));
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->confirmingDelete = true;
    }

    public function delete(): void
    {
        $record = $this->model()::query()->findOrFail($this->deletingId);
        $this->form->deleteFiles($record);
        $record->delete();

        $this->confirmingDelete = false;
        $this->deletingId = null;
        $this->dispatch('toast', message: $this->entity().' deleted');
    }
}
