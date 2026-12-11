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

    /** File fields the user removed (App\Livewire\Concerns\StagesFiles); set by the page before saving. */
    protected array $removedFiles = [];

    public function load(?Model $record): void
    {
        $this->reset();
        $this->record = $record;
        if ($record) {
            $this->fill($this->attributesFrom($record));
        }
    }

    /** @param list<string> $fields */
    public function removingFiles(array $fields): static
    {
        $this->removedFiles = $fields;

        return $this;
    }

    protected function removes(string $field): bool
    {
        return in_array($field, $this->removedFiles, true);
    }

    public function isNew(): bool
    {
        return $this->record === null;
    }

    /** @return array<string, mixed> */
    abstract protected function attributesFrom(Model $record): array;

    abstract public function save(): Model;
}
