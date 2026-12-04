<?php

namespace App\Livewire\Forms;

use App\Models\Specialist;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class SpecialistForm extends RecordForm
{
    public string $name = '';

    public string $description = '';

    public string $icon = 'target';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('specialists', 'name')->ignore($this->record?->getKey())],
            'description' => ['nullable', 'string', 'max:3000'],
            'icon' => ['required', Rule::in(config('portfolio.icon_choices'))],
        ];
    }

    protected function attributesFrom(Model $record): array
    {
        return [
            'name' => $record->name, 'description' => (string) $record->description, 'icon' => $record->icon,
        ];
    }

    public function save(): Model
    {
        $specialist = $this->record ?? new Specialist;
        $data = $this->validate();
        $specialist->fill($data)->save();

        return $specialist;
    }
}
