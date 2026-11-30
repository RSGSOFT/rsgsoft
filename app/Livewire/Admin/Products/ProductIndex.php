<?php

namespace App\Livewire\Admin\Products;

use App\Actions\Admin\Catalog\RestoreProduct;
use App\Enums\Deployment;
use App\Enums\ProductStatus;
use App\Enums\SalesModel;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Concerns\WithCatalogList;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use App\Support\AdminSearch;
use App\Support\CategoryOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class ProductIndex extends Component
{
    use AuthorizesAdmin, WithCatalogList;

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $vendor = '';

    #[Url(except: '')]
    public string $category = '';

    /**
     * '' = all, '1' = featured, '0' = not featured.
     */
    #[Url(except: '')]
    public string $featured = '';

    #[Url(except: '')]
    public string $deployment = '';

    #[Url(as: 'sales_model', except: '')]
    public string $salesModel = '';

    /**
     * '' = products in the catalog, 'only' = soft-deleted products (can be restored).
     */
    #[Url(except: '')]
    public string $trashed = '';

    public function restore(int $id, RestoreProduct $restoreProduct): void
    {
        $product = $restoreProduct->handle($id);

        $this->flash = __('admin.products.restored', ['name' => $product->name]);
        $this->flashType = 'success';
    }

    public function render(): View
    {
        $deleting = $this->recordBeingDeleted();

        return view('livewire.admin.products.index', [
            'products' => $this->query()->paginate($this->perPageValue()),
            'vendors' => Vendor::query()->orderBy('name')->get(['id', 'name']),
            'categoryOptions' => CategoryOptions::tree(),
            'deletingLeads' => $deleting instanceof Product ? $deleting->leads()->count() : 0,
            ...$this->listViewData(),
        ])->title(__('admin.products.title'));
    }

    /**
     * @return Builder<Product>
     */
    protected function query(): Builder
    {
        $query = Product::query()
            ->with(['vendor:id,name', 'category'])
            ->withCount('editions');

        if ($this->trashed === 'only') {
            $query->onlyTrashed();
        }

        AdminSearch::apply($query, $this->search, ['name', 'slug']);

        if (ProductStatus::tryFrom($this->status) !== null) {
            $query->where('status', $this->status);
        }

        if (ctype_digit($this->vendor)) {
            $query->where('vendor_id', (int) $this->vendor);
        }

        if (ctype_digit($this->category)) {
            // A top-level category also lists the products of its sub-categories.
            $ids = Category::query()
                ->whereKey((int) $this->category)
                ->orWhere('parent_id', (int) $this->category)
                ->pluck('id');
            $query->whereIn('category_id', $ids);
        }

        if (in_array($this->featured, ['0', '1'], true)) {
            $query->where('is_featured', $this->featured === '1');
        }

        if (Deployment::tryFrom($this->deployment) !== null) {
            $query->whereJsonContains('deployment', $this->deployment);
        }

        if (SalesModel::tryFrom($this->salesModel) !== null) {
            $query->where('sales_model', $this->salesModel);
        }

        return match ($this->sortValue()) {
            'name' => $query->orderBy('name')->orderBy('id'),
            'updated' => $query->latest('updated_at')->orderByDesc('id'),
            default => $query->orderBy('sort_order')->orderBy('name')->orderBy('id'),
        };
    }

    protected function modelClass(): string
    {
        return Product::class;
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
            'updated' => __('admin.products.sort_updated'),
        ];
    }
}
