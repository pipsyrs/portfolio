<?php

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

/** Delete a listed record behind a confirmation dialog. The component implements model() and entity(). */
trait WithConfirmDelete
{
    public bool $confirmingDelete = false;

    #[Locked]
    public ?int $deletingId = null;

    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function entity(): string;

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->confirmingDelete = true;
    }

    public function delete(): void
    {
        $this->model()::query()->findOrFail($this->deletingId)->delete();

        $this->reset('confirmingDelete', 'deletingId');
        $this->dispatch('toast', message: $this->entity().' deleted');
    }
}
