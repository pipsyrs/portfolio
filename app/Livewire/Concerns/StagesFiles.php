<?php

namespace App\Livewire\Concerns;

use App\Support\Uploads;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * File fields that change only when the form is saved, the same way on every page: a new upload
 * stays temporary (and can be discarded) until the save; removing a stored file only marks it,
 * and the file is deleted by the save. Pages describe their fields in fileFields() and render
 * each with <x-ui.dropzone :file="$files[field]">.
 */
trait StagesFiles
{
    /** Fields whose stored file is removed on the next save. */
    #[Locked]
    public array $removedFiles = [];

    /**
     * field => ['model' => upload property (e.g. "form.logo"), 'stored' => stored path, 'label' => name shown for non-images]
     *
     * @return array<string, array{model: string, stored: ?string, label?: string}>
     */
    abstract protected function fileFields(): array;

    /** Discards a pending upload; otherwise marks the stored file for removal on save. */
    public function removeFile(string $field): void
    {
        $config = $this->fileFields()[$field] ?? null;
        abort_unless($config, 404);

        $upload = data_get($this, $config['model']);
        if ($upload instanceof TemporaryUploadedFile) {
            $upload->delete();
            data_set($this, $config['model'], null);
            $this->resetValidation($config['model']);

            return;
        }
        if ($config['stored'] && ! in_array($field, $this->removedFiles, true)) {
            $this->removedFiles[] = $field;
        }
    }

    /** Keeps a stored file that was marked for removal. */
    public function restoreFile(string $field): void
    {
        $this->removedFiles = array_values(array_diff($this->removedFiles, [$field]));
    }

    protected function removesFile(string $field): bool
    {
        return in_array($field, $this->removedFiles, true) && isset($this->fileFields()[$field]);
    }

    /** Fields of $this->removedFiles that exist (the list is only changed server-side, but stay strict). */
    protected function removedFileFields(): array
    {
        return array_values(array_filter($this->removedFiles, $this->removesFile(...)));
    }

    /** After a save, or to cancel every pending change. */
    protected function resetFiles(): void
    {
        foreach ($this->fileFields() as $config) {
            data_set($this, $config['model'], null);
        }
        $this->removedFiles = [];
    }

    /**
     * What x-ui.dropzone shows for each field.
     *
     * @return array<string, array{field: string, preview: ?string, name: ?string, url: ?string, image: bool, pending: bool, removed: bool}>
     */
    protected function fileStates(): array
    {
        $states = [];
        foreach ($this->fileFields() as $field => $config) {
            $upload = data_get($this, $config['model']);
            $upload = $upload instanceof TemporaryUploadedFile ? $upload : null;
            $stored = $config['stored'] ?: null;
            $removed = ! $upload && $stored && $this->removesFile($field);
            $shown = $upload || $removed ? null : $stored;

            $states[$field] = [
                'field' => $field,
                'preview' => $upload?->isPreviewable() ? $upload->temporaryUrl() : (Uploads::isImage($shown) ? Uploads::url($shown) : null),
                'name' => match (true) {
                    (bool) $upload => $upload->getClientOriginalName(),
                    (bool) $stored => Uploads::isImage($stored) ? 'Current image' : ($config['label'] ?? basename($stored)),
                    default => null,
                },
                'url' => Uploads::url($shown),
                'image' => $upload ? $upload->isPreviewable() : Uploads::isImage($stored),
                'pending' => (bool) $upload,
                'removed' => (bool) $removed,
            ];
        }

        return $states;
    }
}
