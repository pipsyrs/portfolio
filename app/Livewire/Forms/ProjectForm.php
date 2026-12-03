<?php

namespace App\Livewire\Forms;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Support\Locales;
use App\Support\Uploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProjectForm extends RecordForm
{
    public const MAX_GALLERY = 8;

    public string $title = '';

    public string $slug = '';

    public string $summary = '';

    public string $description = '';

    public string $status = 'draft';

    public bool $is_featured = false;

    public string $category = 'web_app';

    public string $client = '';

    public string $role = '';

    public int|string $year = '';

    public string $live_url = '';

    public string $repository_url = '';

    /** @var list<int> */
    public array $tech_stack_ids = [];

    /** @var list<int> */
    public array $infra_tool_ids = [];

    public $thumbnail = null;

    /** @var array<int, mixed> new gallery uploads */
    public array $gallery = [];

    /** @var array<string, string> */
    public array $translations = [];

    protected function rules(): array
    {
        $existing = $this->record?->images()->count() ?? 0;

        $rules = [
            'title' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('projects', 'slug')->ignore($this->record?->getKey())],
            'summary' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:20000'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'is_featured' => ['boolean'],
            'category' => ['required', Rule::enum(ProjectCategory::class)],
            'client' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'min:1990', 'max:'.(now()->year + 1)],
            'live_url' => ['nullable', 'url:https,http', 'max:255'],
            'repository_url' => ['nullable', 'url:https,http', 'max:255'],
            'tech_stack_ids' => ['array', 'max:20'],
            'tech_stack_ids.*' => ['integer', 'distinct', Rule::exists('tech_stacks', 'id')],
            'infra_tool_ids' => ['array', 'max:20'],
            'infra_tool_ids.*' => ['integer', 'distinct', Rule::exists('infra_tools', 'id')],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery' => ['array', 'max:'.max(0, self::MAX_GALLERY - $existing)],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];

        return $rules + Project::translationRules($rules);
    }

    protected function messages(): array
    {
        return [
            'slug.regex' => 'Use lowercase letters, numbers and hyphens only.',
            'gallery.max' => 'A project can have up to '.self::MAX_GALLERY.' gallery images.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'live_url' => 'live URL', 'repository_url' => 'repository URL',
            'tech_stack_ids' => 'tech stack', 'infra_tool_ids' => 'infra & tools', 'gallery.*' => 'gallery image',
        ];
    }

    protected function attributesFrom(Model $record): array
    {
        /** @var Project $record */
        return [
            ...Arr::map($record->only(['title', 'slug', 'summary', 'description', 'client', 'role', 'live_url', 'repository_url']), fn ($v) => (string) $v),
            'status' => $record->status->value,
            'category' => $record->category->value,
            'is_featured' => $record->is_featured,
            'year' => $record->year ?? '',
            'tech_stack_ids' => $record->techStacks()->pluck('tech_stacks.id')->all(),
            'infra_tool_ids' => $record->infraTools()->pluck('infra_tools.id')->all(),
            'translations' => $record->translationValues(Locales::secondary()),
        ];
    }

    public function save(): Model
    {
        $data = $this->validate();

        return DB::transaction(function () use ($data) {
            $project = $this->record ?? new Project;
            $project->fill(Arr::except($data, ['tech_stack_ids', 'infra_tool_ids', 'thumbnail', 'gallery', 'translations']))
                ->setTranslation(Locales::secondary(), $data['translations'] ?? []);
            $project->year = $data['year'] === '' ? null : $data['year'];

            if ($project->status === ProjectStatus::Published && $project->published_at === null) {
                $project->published_at = now();
            }
            if ($this->thumbnail) {
                $project->thumbnail_path = Uploads::replace($project->thumbnail_path, Uploads::image($this->thumbnail, 'projects'));
            }
            $project->save();

            $project->techStacks()->sync($data['tech_stack_ids']);
            $project->infraTools()->sync($data['infra_tool_ids']);

            $order = (int) $project->images()->max('sort_order');
            foreach ($this->gallery as $image) {
                $project->images()->create(['path' => Uploads::image($image, 'projects/gallery'), 'sort_order' => ++$order]);
            }

            $this->record = $project;
            $this->reset('thumbnail', 'gallery');

            return $project;
        });
    }

    public function deleteFiles(Model $record): void
    {
        /** @var Project $record */
        Uploads::delete($record->thumbnail_path);
        $record->images->each(fn ($image) => Uploads::delete($image->path));
    }
}
