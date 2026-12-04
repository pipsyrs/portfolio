<?php

namespace App\Livewire\Forms;

use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ServiceForm extends RecordForm
{
    public string $title = '';

    public string $icon = 'code';

    public string $short_description = '';

    public string $description = '';

    public int|string $sort_order = 0;

    public bool $is_active = true;

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:80'],
            'icon' => ['required', Rule::in(config('portfolio.icon_choices'))],
            'short_description' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:10000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['short_description' => 'short description', 'sort_order' => 'display order'];
    }

    public function load(?Model $record): void
    {
        parent::load($record);
        if ($record === null) {
            $this->sort_order = (int) Service::query()->max('sort_order') + 1;
        }
    }

    protected function attributesFrom(Model $record): array
    {
        return [
            ...$record->only(['title', 'icon', 'short_description', 'sort_order', 'is_active']),
            'description' => (string) $record->description,
        ];
    }

    public function save(): Model
    {
        $service = $this->record ?? new Service;
        $data = $this->validate();
        $service->fill($data)->save();

        return $service;
    }
}
