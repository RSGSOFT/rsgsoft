<?php

namespace App\Livewire\Admin\Categories;

use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Concerns\WithCatalogList;
use App\Models\Category;
use App\Support\AdminSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class CategoryIndex extends Component
{
    use AuthorizesAdmin, WithCatalogList;

    /**
     * '' = all, '1' = active, '0' = inactive.
     */
    #[Url(except: '')]
    public string $active = '';

    /**
     * '' = all, 'top' = top-level only, 'sub' = sub-categories only.
     */
    #[Url(except: '')]
    public string $level = '';

    public function render(): View
    {
        return view('livewire.admin.categories.index', [
            'categories' => $this->query()->paginate($this->perPageValue()),
            ...$this->listViewData(),
        ])->title(__('admin.categories.title'));
    }

    /**
     * @return Builder<Category>
     */
    protected function query(): Builder
    {
        $query = Category::query()->with('parent')->withCount(['products', 'children']);

        AdminSearch::apply($query, $this->search, ['slug'], ['name']);

        if (in_array($this->active, ['0', '1'], true)) {
            $query->where('is_active', $this->active === '1');
        }

        if ($this->level === 'top') {
            $query->whereNull('parent_id');
        } elseif ($this->level === 'sub') {
            $query->whereNotNull('parent_id');
        }

        $nameColumn = 'name->'.app()->getLocale();

        return match ($this->sortValue()) {
            'name' => $query->orderBy($nameColumn)->orderBy('id'),
            default => $query->orderBy('sort_order')->orderBy($nameColumn)->orderBy('id'),
        };
    }

    protected function modelClass(): string
    {
        return Category::class;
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
