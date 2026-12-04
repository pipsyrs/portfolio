<?php

namespace App\Livewire;

use App\Livewire\Forms\RecordForm;
use App\Support\Uploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Full-page create/edit of one record: the same flow and layout (x-ui.form-page) for every
 * dashboard module. Subclasses declare a `$form` (RecordForm), the constants below, and a
 * mount() with the route-bound model that calls open().
 *
 * @property RecordForm $form
 */
abstract class RecordPage extends Component
{
    use WithFileUploads;

    /** Singular name, e.g. "Career". */
    protected const ENTITY = '';

    /** Attribute shown as the page title when editing. */
    protected const TITLE_ATTRIBUTE = 'name';

    protected const INDEX_ROUTE = '';

    protected const EDIT_ROUTE = '';

    public bool $confirmingDelete = false;

    protected function open(?Model $record): void
    {
        $this->form->load($record?->exists ? $record : null);
    }

    public function save(): void
    {
        $isNew = $this->form->isNew();
        $record = $this->form->save();

        session()->flash('toast', ['message' => static::ENTITY.($isNew ? ' created' : ' updated'), 'type' => 'success']);
        $this->redirectRoute(static::EDIT_ROUTE, $record, navigate: true);
    }

    public function delete(): void
    {
        $record = $this->form->record;
        abort_unless($record, 404);
        $record->delete();

        session()->flash('toast', ['message' => static::ENTITY.' deleted', 'type' => 'success']);
        $this->redirectRoute(static::INDEX_ROUTE, navigate: true);
    }

    /** Preview of a pending upload, or of the stored file. */
    protected function preview(?TemporaryUploadedFile $upload, ?string $storedPath): ?string
    {
        return $upload?->isPreviewable() ? $upload->temporaryUrl() : Uploads::url($storedPath);
    }

    /** Renders the module's form inside x-ui.form-page; $data is passed to the view. */
    protected function page(string $view, array $data = [])
    {
        $record = $this->form->record;
        $heading = $record ? (string) $record->{static::TITLE_ATTRIBUTE} : 'New '.Str::lower(static::ENTITY);

        return view($view, [
            'record' => $record,
            'entity' => static::ENTITY,
            'heading' => $heading,
            'indexRoute' => static::INDEX_ROUTE,
            ...$data,
        ])->title($record ? 'Edit '.$heading : $heading);
    }
}
