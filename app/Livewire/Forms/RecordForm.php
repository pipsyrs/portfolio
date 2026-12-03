<?php

namespace App\Livewire\Forms;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Form;

/** A form that creates or updates one Eloquent record. */
abstract class RecordForm extends Form
{
    #[Locked]
    public ?Model $record = null;

    public function load(?Model $record): void
    {
        $this->reset();
        $this->record = $record;
        if ($record) {
            $this->fill($this->attributesFrom($record));
        }
    }

    public function isNew(): bool
    {
        return $this->record === null;
    }

    /** Remove files owned by the record before it is deleted. */
    public function deleteFiles(Model $record): void {}

    /** @return array<string, mixed> */
    abstract protected function attributesFrom(Model $record): array;

    abstract public function save(): Model;
}
