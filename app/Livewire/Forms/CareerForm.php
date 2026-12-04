<?php

namespace App\Livewire\Forms;

use App\Enums\EmploymentType;
use App\Models\Career;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class CareerForm extends RecordForm
{
    public string $company = '';

    public string $position = '';

    public string $employment_type = 'full_time';

    public string $location = '';

    public string $start_date = '';

    public string $end_date = '';

    public bool $is_current = false;

    public string $description = '';

    /** @var list<int> */
    public array $tech_stack_ids = [];

    /** @var array<string, string> */
    public array $translations = [];

    protected function rules(): array
    {
        $rules = [
            'company' => ['required', 'string', 'max:120'],
            'position' => ['required', 'string', 'max:120'],
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'location' => ['nullable', 'string', 'max:120'],
            'start_date' => ['required', 'date', 'before_or_equal:today'],
            'end_date' => [Rule::excludeIf($this->is_current), 'required', 'date', 'after_or_equal:start_date'],
            'is_current' => ['boolean'],
            'description' => ['nullable', 'string', 'max:10000'],
            'tech_stack_ids' => ['array', 'max:20'],
            'tech_stack_ids.*' => ['integer', 'distinct', Rule::exists('tech_stacks', 'id')],
        ];

        return $rules + Career::translationRules($rules);
    }

    protected function validationAttributes(): array
    {
        return ['start_date' => 'start date', 'end_date' => 'end date', 'tech_stack_ids' => 'tech stack'];
    }

    protected function attributesFrom(Model $record): array
    {
        /** @var Career $record */
        return [
            ...$record->only(['company', 'position', 'is_current']),
            'employment_type' => $record->employment_type->value,
            'location' => (string) $record->location,
            'description' => (string) $record->description,
            'start_date' => $record->start_date->format('Y-m-d'),
            'end_date' => (string) $record->end_date?->format('Y-m-d'),
            'tech_stack_ids' => $record->techStacks()->pluck('tech_stacks.id')->all(),
            'translations' => $record->translationValues(Locales::secondary()),
        ];
    }

    public function save(): Model
    {
        $data = $this->validate();
        $data['end_date'] = $this->is_current ? null : $data['end_date'];

        $career = $this->record ?? new Career;
        $career->fill(Arr::except($data, ['tech_stack_ids', 'translations']))
            ->setTranslation(Locales::secondary(), $data['translations'] ?? [])->save();
        $career->techStacks()->sync($data['tech_stack_ids']);

        return $career;
    }
}
