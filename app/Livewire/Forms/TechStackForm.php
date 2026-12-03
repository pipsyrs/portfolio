<?php

namespace App\Livewire\Forms;

use App\Enums\TechType;
use App\Models\TechStack;
use App\Support\Uploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class TechStackForm extends RecordForm
{
    public string $name = '';

    public string $type = 'framework';

    public string $color = '#4F46E5';

    public $logo = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('tech_stacks', 'name')->ignore($this->record?->getKey())],
            'type' => ['required', Rule::enum(TechType::class)],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ];
    }

    protected function messages(): array
    {
        return ['color.regex' => 'Use a hex colour like #4F46E5.'];
    }

    protected function attributesFrom(Model $record): array
    {
        return ['name' => $record->name, 'type' => $record->type->value, 'color' => (string) $record->color];
    }

    public function save(): Model
    {
        $data = $this->validate();
        $tech = $this->record ?? new TechStack;
        $tech->fill(Arr::except($data, 'logo'));
        if ($this->logo) {
            $tech->logo_path = Uploads::replace($tech->logo_path, Uploads::image($this->logo, 'logos', 256));
        }
        $tech->save();

        return $tech;
    }

    public function deleteFiles(Model $record): void
    {
        Uploads::delete($record->logo_path);
    }
}
