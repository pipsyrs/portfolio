<?php

namespace App\Livewire\Forms;

use App\Enums\InfraCategory;
use App\Models\InfraTool;
use App\Support\Uploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class InfraToolForm extends RecordForm
{
    public string $name = '';

    public string $category = 'cloud';

    public $logo = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('infra_tools', 'name')->ignore($this->record?->getKey())],
            'category' => ['required', Rule::enum(InfraCategory::class)],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ];
    }

    protected function attributesFrom(Model $record): array
    {
        return ['name' => $record->name, 'category' => $record->category->value];
    }

    public function save(): Model
    {
        $data = $this->validate();
        $tool = $this->record ?? new InfraTool;
        $tool->fill(Arr::except($data, 'logo'));
        if ($this->logo) {
            $tool->logo_path = Uploads::replace($tool->logo_path, Uploads::image($this->logo, 'logos', 256));
        }
        $tool->save();

        return $tool;
    }

    public function deleteFiles(Model $record): void
    {
        Uploads::delete($record->logo_path);
    }
}
