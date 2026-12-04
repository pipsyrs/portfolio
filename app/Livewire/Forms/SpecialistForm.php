<?php

namespace App\Livewire\Forms;

use App\Models\Specialist;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class SpecialistForm extends RecordForm
{
    public string $name = '';

    public string $description = '';

    public string $icon = 'target';

    /** @var array<string, string> */
    public array $translations = [];

    protected function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:60', Rule::unique('specialists', 'name')->ignore($this->record?->getKey())],
            'description' => ['nullable', 'string', 'max:3000'],
            'icon' => ['required', Rule::in(config('portfolio.icon_choices'))],
        ];

        return $rules + Specialist::translationRules($rules);
    }

    protected function attributesFrom(Model $record): array
    {
        return [
            'name' => $record->name, 'description' => (string) $record->description, 'icon' => $record->icon,
            'translations' => $record->translationValues(Locales::secondary()),
        ];
    }

    public function save(): Model
    {
        $specialist = $this->record ?? new Specialist;
        $data = $this->validate();
        $specialist->fill(Arr::except($data, 'translations'))
            ->setTranslation(Locales::secondary(), $data['translations'] ?? [])->save();

        return $specialist;
    }
}
