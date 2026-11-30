<?php

namespace App\Livewire\Admin\Concerns;

use App\Actions\Admin\Catalog\DeleteCatalogRecord;
use App\Actions\Admin\Catalog\DeletionBlocked;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Shared state for catalog list screens: search, per-page, sort, flash message and the two-step delete.
 */
trait WithCatalogList
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'per_page', except: 25)]
    public int $perPage = 25;

    #[Url(except: 'default')]
    public string $sort = 'default';

    #[Locked]
    public ?int $confirmingDeleteId = null;

    #[Locked]
    public ?string $flash = null;

    #[Locked]
    public string $flashType = 'success';

    /**
     * @return class-string<Model>
     */
    abstract protected function modelClass(): string;

    /**
     * Name shown in the delete dialog.
     */
    abstract protected function recordLabel(Model $record): string;

    /**
     * @return array<string, string> sort key => label; "default" first
     */
    abstract protected function sortOptions(): array;

    public function mountWithCatalogList(): void
    {
        $status = session('admin.status');
        $this->flash = is_string($status) ? $status : null;
    }

    /**
     * Any filter, search, sort or per-page change starts again from page 1.
     */
    public function updatedWithCatalogList(string $property): void
    {
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeleteId = $this->modelClass()::query()->findOrFail($id)->getKey();
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeleteId = null;
    }

    public function deleteConfirmed(DeleteCatalogRecord $delete): void
    {
        $record = $this->recordBeingDeleted();
        $this->confirmingDeleteId = null;

        if ($record === null) {
            return;
        }

        try {
            $delete->handle($record);
            $this->flash = __('admin.common.deleted');
            $this->flashType = 'success';
        } catch (DeletionBlocked $exception) {
            $this->flash = $exception->getMessage();
            $this->flashType = 'error';
        }
    }

    public function paginationView(): string
    {
        return 'livewire.admin.partials.pagination';
    }

    /**
     * @return list<int>
     */
    public function perPageOptions(): array
    {
        return [10, 25, 50, 100];
    }

    protected function perPageValue(): int
    {
        return in_array($this->perPage, $this->perPageOptions(), true) ? $this->perPage : 25;
    }

    protected function sortValue(): string
    {
        return array_key_exists($this->sort, $this->sortOptions()) ? $this->sort : 'default';
    }

    protected function recordBeingDeleted(): ?Model
    {
        return $this->confirmingDeleteId === null
            ? null
            : $this->modelClass()::query()->find($this->confirmingDeleteId);
    }

    /**
     * Data every list view needs besides its records.
     *
     * @return array{sortOptions: array<string, string>, perPageOptions: list<int>, deletingLabel: ?string}
     */
    protected function listViewData(): array
    {
        $deleting = $this->recordBeingDeleted();

        return [
            'sortOptions' => $this->sortOptions(),
            'perPageOptions' => $this->perPageOptions(),
            'deletingLabel' => $deleting === null ? null : $this->recordLabel($deleting),
        ];
    }
}
