<?php

namespace App\Livewire\Forms;

use App\Models\Certification;
use App\Support\Locales;
use App\Support\Uploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class CertificationForm extends RecordForm
{
    public string $name = '';

    public string $issuer = '';

    public string $description = '';

    /** Comma-separated in the form, stored as a JSON list. */
    public string $skills = '';

    public string $issue_date = '';

    public string $expiry_date = '';

    public bool $no_expiry = false;

    public string $credential_id = '';

    public string $credential_url = '';

    /** @var TemporaryUploadedFile|null */
    public $file = null;

    /** @var array<string, string> */
    public array $translations = [];

    protected function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'issuer' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'skills' => ['nullable', 'string', 'max:500'],
            'issue_date' => ['required', 'date', 'before_or_equal:today'],
            'expiry_date' => [Rule::excludeIf($this->no_expiry), 'required', 'date', 'after:issue_date'],
            'no_expiry' => ['boolean'],
            'credential_id' => ['nullable', 'string', 'max:100'],
            'credential_url' => ['nullable', 'url:https,http', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];

        return $rules + Certification::translationRules($rules);
    }

    protected function validationAttributes(): array
    {
        return ['issue_date' => 'issue date', 'expiry_date' => 'expiry date', 'credential_url' => 'credential URL'];
    }

    protected function attributesFrom(Model $record): array
    {
        /** @var Certification $record */
        return [
            'name' => $record->name,
            'issuer' => $record->issuer,
            'description' => (string) $record->description,
            'skills' => implode(', ', $record->skills ?? []),
            'issue_date' => $record->issue_date->format('Y-m-d'),
            'expiry_date' => (string) $record->expiry_date?->format('Y-m-d'),
            'no_expiry' => $record->expiry_date === null,
            'credential_id' => (string) $record->credential_id,
            'credential_url' => (string) $record->credential_url,
            'translations' => $record->translationValues(Locales::secondary()),
        ];
    }

    public function save(): Model
    {
        $data = $this->validate();
        $data['expiry_date'] = $this->no_expiry ? null : $data['expiry_date'];
        $data['description'] = ($data['description'] ?? '') === '' ? null : $data['description'];
        $data['skills'] = self::skillList($data['skills'] ?? '') ?: null;

        $certification = $this->record ?? new Certification;
        $certification->fill(Arr::except($data, ['file', 'no_expiry', 'translations']))
            ->setTranslation(Locales::secondary(), $data['translations'] ?? []);

        if ($this->file) {
            $stored = str_starts_with((string) $this->file->getMimeType(), 'image/')
                ? Uploads::image($this->file, 'certifications')
                : Uploads::file($this->file, 'certifications');
            $certification->file_path = Uploads::replace($certification->file_path, $stored);
        }

        $certification->save();

        return $certification;
    }

    public function deleteFiles(Model $record): void
    {
        Uploads::delete($record->file_path);
    }

    /** "OOP, Database design" → ["OOP", "Database design"] (unique, at most 12 × 60 chars). */
    public static function skillList(string $input): array
    {
        return collect(explode(',', $input))
            ->map(fn ($skill) => mb_substr(trim(preg_replace('/\s+/', ' ', $skill)), 0, 60))
            ->filter()->unique(fn ($skill) => mb_strtolower($skill))->take(12)->values()->all();
    }
}
