<?php

namespace App\Livewire\Projects;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Livewire\Forms\ProjectForm;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Support\Options;
use App\Support\Uploads;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class Edit extends Component
{
    use WithFileUploads;

    public ProjectForm $form;

    /** Once the slug is edited by hand it no longer follows the title. */
    public bool $slugTouched = false;

    public bool $confirmingDelete = false;

    public function mount(?Project $project = null): void
    {
        $this->form->load($project?->exists ? $project : null);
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

    public function save(?string $status = null): void
    {
        if ($status !== null && ProjectStatus::tryFrom($status)) {
            $this->form->status = $status;
        }
        $isNew = $this->form->isNew();
        $project = $this->form->save();

        session()->flash('toast', ['message' => $isNew ? 'Project created' : 'Project updated', 'type' => 'success']);
        $this->redirectRoute('projects.edit', $project, navigate: true);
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

    public function delete(): void
    {
        $project = $this->form->record;
        abort_unless($project, 404);
        $this->form->deleteFiles($project->load('images'));
        $project->delete();

        session()->flash('toast', ['message' => 'Project deleted', 'type' => 'success']);
        $this->redirectRoute('projects.index', navigate: true);
    }

    public function render()
    {
        $project = $this->form->record;

        return view('livewire.projects.edit', [
            'project' => $project,
            'images' => $project?->images()->get() ?? collect(),
            'descriptionHtml' => (new Project(['description' => $this->form->description]))->descriptionHtml(),
            'categoryOptions' => ProjectCategory::options(),
            'statusOptions' => ProjectStatus::options(),
            'techOptions' => Options::techStacks(),
            'infraOptions' => Options::infraTools(),
            'thumbnailPreview' => $this->form->thumbnail?->isPreviewable() ? $this->form->thumbnail->temporaryUrl() : Uploads::url($project?->thumbnail_path),
        ])->title($project ? 'Edit '.$project->title : 'New project');
    }
}
