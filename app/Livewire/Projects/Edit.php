<?php

namespace App\Livewire\Projects;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Livewire\Forms\ProjectForm;
use App\Livewire\RecordPage;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Support\Options;
use App\Support\Uploads;
use Illuminate\Support\Str;

class Edit extends RecordPage
{
    protected const ENTITY = 'Project';

    protected const TITLE_ATTRIBUTE = 'title';

    protected const INDEX_ROUTE = 'projects.index';

    protected const EDIT_ROUTE = 'projects.edit';

    public ProjectForm $form;

    /** Once the slug is edited by hand it no longer follows the title. */
    public bool $slugTouched = false;

    public function mount(?Project $project = null): void
    {
        $this->open($project);
        $this->slugTouched = $project?->exists ?? false;
    }

    public function updatedFormTitle(string $value): void
    {
        if (! $this->slugTouched) {
            $this->form->slug = Str::slug($value);
        }
    }

    public function updatedFormSlug(string $value): void
    {
        $this->slugTouched = true;
        $this->form->slug = Str::slug($value);
    }

    public function updatedFormThumbnail(): void
    {
        $this->form->validateOnly('thumbnail');
    }

    public function updatedFormGallery(): void
    {
        $this->form->validateOnly('gallery');
        $this->form->validateOnly('gallery.*');
    }

    public function removeThumbnail(): void
    {
        if ($this->form->thumbnail) {
            $this->form->thumbnail = null;

            return;
        }
        $project = $this->form->record;
        if ($project?->thumbnail_path) {
            Uploads::delete($project->thumbnail_path);
            $project->update(['thumbnail_path' => null]);
        }
    }

    public function removeUpload(int $index): void
    {
        unset($this->form->gallery[$index]);
        $this->form->gallery = array_values($this->form->gallery);
    }

    public function removeImage(int $id): void
    {
        $image = ProjectImage::query()->where('project_id', $this->form->record?->getKey())->findOrFail($id);
        Uploads::delete($image->path);
        $image->delete();
    }

    public function render()
    {
        $project = $this->form->record;

        return $this->page('livewire.projects.edit', [
            'images' => $project?->images()->get() ?? collect(),
            'categoryOptions' => ProjectCategory::options(),
            'statusOptions' => ProjectStatus::options(),
            'techOptions' => Options::techStacks(),
            'infraOptions' => Options::infraTools(),
            'thumbnailPreview' => $this->preview($this->form->thumbnail, $project?->thumbnail_path),
        ]);
    }
}
