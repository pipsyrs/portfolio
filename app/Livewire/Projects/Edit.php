<?php

namespace App\Livewire\Projects;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Livewire\Forms\ProjectForm;
use App\Livewire\RecordPage;
use App\Models\Project;
use App\Support\Options;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class Edit extends RecordPage
{
    protected const ENTITY = 'Project';

    protected const TITLE_ATTRIBUTE = 'title';

    protected const INDEX_ROUTE = 'projects.index';

    protected const EDIT_ROUTE = 'projects.edit';

    public ProjectForm $form;

    /** Once the slug is edited by hand it no longer follows the title. */
    public bool $slugTouched = false;

    /** @var list<int> stored gallery images that are deleted on save */
    #[Locked]
    public array $removedImages = [];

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

    /** New uploads beyond the gallery limit are dropped, so the form never holds more than fits. */
    public function updatedFormGallery(): void
    {
        $this->form->gallery = array_values(array_filter($this->form->gallery, fn ($file) => $file instanceof TemporaryUploadedFile));
        $room = $this->gallery()->galleryRoom();
        $skipped = count($this->form->gallery) - $room;
        if ($skipped > 0) {
            array_map(fn (TemporaryUploadedFile $file) => $file->delete(), array_slice($this->form->gallery, $room));
            $this->form->gallery = array_slice($this->form->gallery, 0, $room);
        }

        $this->resetGalleryErrors();
        $this->form->validateOnly('gallery.*');
        if ($skipped > 0) {
            $this->addError('form.gallery', 'A project can have up to '.ProjectForm::MAX_GALLERY.' gallery images; '.$skipped.' '.Str::plural('file', $skipped).' skipped.');
        }
    }

    /** Drops a new, not yet saved gallery upload. */
    public function discardGalleryUpload(int $index): void
    {
        $file = $this->form->gallery[$index] ?? null;
        if ($file instanceof TemporaryUploadedFile) {
            $file->delete();
        }
        unset($this->form->gallery[$index]);
        $this->form->gallery = array_values($this->form->gallery);
        $this->resetGalleryErrors();
    }

    /** Marks a stored gallery image for deletion on save. */
    public function removeImage(int $id): void
    {
        $exists = $this->form->record?->images()->whereKey($id)->exists();
        abort_unless($exists, 404);
        $this->removedImages = array_values(array_unique([...$this->removedImages, $id]));
    }

    public function restoreImage(int $id): void
    {
        // Restoring must not push the gallery past its limit.
        if ($this->gallery()->galleryRoom() - count($this->form->gallery) <= 0) {
            $this->addError('form.gallery', 'Remove a new image first: a project can have up to '.ProjectForm::MAX_GALLERY.' gallery images.');

            return;
        }
        $this->removedImages = array_values(array_diff($this->removedImages, [$id]));
    }

    public function save(): void
    {
        $this->gallery();
        parent::save();
    }

    protected function fileFields(): array
    {
        return ['thumbnail' => ['model' => 'form.thumbnail', 'stored' => $this->form->record?->thumbnail_path]];
    }

    /** The form, aware of the images marked for removal. */
    private function gallery(): ProjectForm
    {
        return $this->form->removingImages($this->removedImages);
    }

    private function resetGalleryErrors(): void
    {
        $bag = $this->getErrorBag();
        foreach ($bag->keys() as $key) {
            if (Str::is(['form.gallery', 'form.gallery.*'], $key)) {
                $bag->forget($key);
            }
        }
    }

    public function render()
    {
        $images = $this->form->record?->images()->get() ?? collect();
        $kept = $images->whereNotIn('id', $this->removedImages)->count();

        return $this->page('livewire.projects.edit', [
            'images' => $images,
            'galleryCount' => $kept + count($this->form->gallery),
            'categoryOptions' => ProjectCategory::options(),
            'statusOptions' => ProjectStatus::options(),
            'techOptions' => Options::techStacks(),
            'infraOptions' => Options::infraTools(),
        ]);
    }
}
