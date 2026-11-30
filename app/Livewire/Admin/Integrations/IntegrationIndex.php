<?php

namespace App\Livewire\Admin\Integrations;

use App\Enums\IntegrationType;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Concerns\WithCatalogList;
use App\Models\Integration;
use App\Support\AdminSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class IntegrationIndex extends Component
{
    use AuthorizesAdmin, WithCatalogList;

    #[Url(except: '')]
    public string $type = '';

    public function render(): View
    {
        return view('livewire.admin.integrations.index', [
            'integrations' => $this->query()->paginate($this->perPageValue()),
            ...$this->listViewData(),
        ])->title(__('admin.integrations.title'));
    }

    /**
     * Integrations have no sort_order column: sorted by name, or by type then name.
     *
     * @return Builder<Integration>
     */
    protected function query(): Builder
    {
        $query = Integration::query()->withCount('products');

        AdminSearch::apply($query, $this->search, ['name', 'slug']);

        if (IntegrationType::tryFrom($this->type) !== null) {
            $query->where('type', $this->type);
        }

        return match ($this->sortValue()) {
            'type' => $query->orderBy('type')->orderBy('name')->orderBy('id'),
            default => $query->orderBy('name')->orderBy('id'),
        };
    }

    protected function modelClass(): string
    {
        return Integration::class;
    }

    protected function recordLabel(Model $record): string
    {
        return (string) $record->getAttribute('name');
    }

    protected function sortOptions(): array
    {
        return [
            'default' => __('admin.common.sort_name'),
            'type' => __('admin.integrations.sort_type'),
        ];
    }
}
