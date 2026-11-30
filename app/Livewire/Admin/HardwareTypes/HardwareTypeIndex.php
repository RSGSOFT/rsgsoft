<?php

namespace App\Livewire\Admin\HardwareTypes;

use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Concerns\WithCatalogList;
use App\Models\HardwareType;
use App\Support\AdminSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class HardwareTypeIndex extends Component
{
    use AuthorizesAdmin, WithCatalogList;

    public function render(): View
    {
        return view('livewire.admin.hardware-types.index', [
            'hardwareTypes' => $this->query()->paginate($this->perPageValue()),
            ...$this->listViewData(),
        ])->title(__('admin.hardware_types.title'));
    }

    /**
     * Hardware types have no sort_order or active columns: sorted by name only.
     *
     * @return Builder<HardwareType>
     */
    protected function query(): Builder
    {
        $query = HardwareType::query()->withCount('products');

        AdminSearch::apply($query, $this->search, ['slug'], ['name']);

        return $query->orderBy('name->'.app()->getLocale())->orderBy('id');
    }

    protected function modelClass(): string
    {
        return HardwareType::class;
    }

    protected function recordLabel(Model $record): string
    {
        return (string) $record->getAttribute('name');
    }

    protected function sortOptions(): array
    {
        return [
            'default' => __('admin.common.sort_name'),
        ];
    }
}
