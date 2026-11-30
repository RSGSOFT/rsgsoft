<?php

namespace App\Livewire\Admin\Vendors;

use App\Enums\Market;
use App\Enums\PartnerLevel;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Concerns\WithCatalogList;
use App\Models\Vendor;
use App\Support\AdminSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class VendorIndex extends Component
{
    use AuthorizesAdmin, WithCatalogList;

    /**
     * '' = all, '1' = active, '0' = inactive.
     */
    #[Url(except: '')]
    public string $active = '';

    #[Url(except: '')]
    public string $market = '';

    #[Url(as: 'partner_level', except: '')]
    public string $partnerLevel = '';

    public function render(): View
    {
        return view('livewire.admin.vendors.index', [
            'vendors' => $this->query()->paginate($this->perPageValue()),
            ...$this->listViewData(),
        ])->title(__('admin.vendors.title'));
    }

    /**
     * @return Builder<Vendor>
     */
    protected function query(): Builder
    {
        $query = Vendor::query()->withCount('products');

        AdminSearch::apply($query, $this->search, ['name', 'slug']);

        if (in_array($this->active, ['0', '1'], true)) {
            $query->where('is_active', $this->active === '1');
        }

        if (Market::tryFrom($this->market) !== null) {
            $query->where('market', $this->market);
        }

        if (PartnerLevel::tryFrom($this->partnerLevel) !== null) {
            $query->where('partner_level', $this->partnerLevel);
        }

        return match ($this->sortValue()) {
            'name' => $query->orderBy('name')->orderBy('id'),
            default => $query->orderBy('sort_order')->orderBy('name')->orderBy('id'),
        };
    }

    protected function modelClass(): string
    {
        return Vendor::class;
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
