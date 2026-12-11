<?php

namespace App\Livewire;

use App\Livewire\Concerns\StagesFiles;
use App\Livewire\Forms\RecordForm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Full-page create/edit of one record: the same flow and layout (x-ui.form-page) for every
 * dashboard module. Subclasses declare a `$form` (RecordForm), the constants below, and a
 * mount() with the route-bound model that calls open(). File fields are listed in fileFields()
 * and only change when the record is saved (StagesFiles).
 *
 * @property RecordForm $form
 */
abstract class RecordPage extends Component
{
    use StagesFiles, WithFileUploads;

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
        // One transaction: replaced or removed files are deleted only once the record is saved.
        $record = DB::transaction(fn () => $this->form->removingFiles($this->removedFileFields())->save());
        $this->resetFiles();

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

    protected function fileFields(): array
    {
        return [];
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
            'files' => $this->fileStates(),
            ...$data,
        ])->title($record ? 'Edit '.$heading : $heading);
    }
}
