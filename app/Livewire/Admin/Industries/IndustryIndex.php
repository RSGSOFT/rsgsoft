<?php

namespace App\Livewire\Admin\Industries;

use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Concerns\WithCatalogList;
use App\Models\Industry;
use App\Support\AdminSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class IndustryIndex extends Component
{
    use AuthorizesAdmin, WithCatalogList;

    public function render(): View
    {
        return view('livewire.admin.industries.index', [
            'industries' => $this->query()->paginate($this->perPageValue()),
            ...$this->listViewData(),
        ])->title(__('admin.industries.title'));
    }

    /**
     * @return Builder<Industry>
     */
    protected function query(): Builder
    {
        $query = Industry::query()->withCount('products');

        AdminSearch::apply($query, $this->search, ['slug'], ['name']);

        $nameColumn = 'name->'.app()->getLocale();

        return match ($this->sortValue()) {
            'name' => $query->orderBy($nameColumn)->orderBy('id'),
            default => $query->orderBy('sort_order')->orderBy($nameColumn)->orderBy('id'),
        };
    }

    protected function modelClass(): string
    {
        return Industry::class;
    }

    protected function recordLabel(Model $record): string
    {
        return (string) $record->getAttribute('name');
    }

    protected function sortOptions(): array
    {
        return [
            'default' => __('admin.common.sort_default'),
            'name' => __('admin.common.sort_name'),
        ];
    }
}
