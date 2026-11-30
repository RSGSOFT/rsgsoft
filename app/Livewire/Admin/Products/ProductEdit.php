<?php

namespace App\Livewire\Admin\Products;

use App\Actions\Admin\Catalog\PreviewPrice;
use App\Actions\Admin\Catalog\SaveProduct;
use App\Enums\IntegrationType;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Concerns\SuggestsSlugs;
use App\Livewire\Admin\Forms\ProductForm;
use App\Models\FeatureGroup;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Integration;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Vendor;
use App\Support\CategoryOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Product create/edit screen with tabs. All state lives in ProductForm; saving goes through SaveProduct.
 */
#[Layout('components.layouts.admin')]
class ProductEdit extends Component
{
    use AuthorizesAdmin, SuggestsSlugs, WithFileUploads;

    #[Locked]
    public ?int $productId = null;

    public ProductForm $form;

    public function mount(?Product $product = null): void
    {
        $product = $product?->exists ? $product : null;
        $this->productId = $product?->getKey();
        $this->form->fillFrom($product);
    }

    public function updatedFormNewImages(): void
    {
        $this->form->acceptNewImages();
    }

    public function addEdition(): void
    {
        $this->form->addEdition();
    }

    public function removeEdition(int $index): void
    {
        $this->form->removeEdition($index);
    }

    public function moveEdition(int $index, int $offset): void
    {
        $this->form->moveEdition($index, $offset);
    }

    public function removeImage(int $index): void
    {
        $this->form->removeImage($index);
    }

    public function moveImage(int $index, int $offset): void
    {
        $this->form->moveImage($index, $offset);
    }

    public function removeBrochure(): void
    {
        $this->form->brochureUpload = null;
        $this->form->removeBrochure = true;
    }

    public function save(SaveProduct $saveProduct): void
    {
        try {
            $this->form->validateFor($this->productId);
        } catch (ValidationException $exception) {
            $this->dispatch('product-form-invalid', tab: $this->firstTabWithError(array_keys($exception->errors())));

            throw $exception;
        }

        $saveProduct->handle($this->product(), $this->form->savePayload());

        session()->flash('admin.status', __('admin.common.saved'));

        $this->redirectRoute('admin.products.index');
    }

    public function render(PreviewPrice $previewPrice): View
    {
        $product = $this->product();

        return view('livewire.admin.products.edit', [
            'product' => $product,
            'tabs' => $this->tabs(),
            'vendors' => Vendor::query()->orderBy('name')->get(['id', 'name', 'is_active']),
            'categoryOptions' => CategoryOptions::tree(true, $product?->category_id),
            'industries' => Industry::query()->ordered()->get(),
            'integrationsByType' => Integration::query()->orderBy('name')->get()->groupBy(fn (Integration $integration): string => $integration->type->value),
            'integrationTypes' => IntegrationType::cases(),
            'hardwareTypes' => HardwareType::query()->orderBy('id')->get(),
            'featureGroups' => FeatureGroup::query()->ordered()->with('features')->get(),
            'productPrice' => $previewPrice->forProduct([
                'status' => $this->form->status,
                'price_display' => $this->form->price_display,
                'price_from' => $this->form->price_from,
                'currency' => $this->form->currency,
                'price_period' => $this->form->price_period,
            ]),
            'editionPrices' => array_map(
                fn (mixed $row): array => $previewPrice->forEdition(is_array($row) ? $row : [], $this->form->status),
                $this->form->editions,
            ),
            'editionLeads' => $product === null ? [] : Lead::query()
                ->whereIn('edition_id', $product->editions()->pluck('id'))
                ->selectRaw('edition_id, count(*) as aggregate')
                ->groupBy('edition_id')
                ->pluck('aggregate', 'edition_id')
                ->all(),
            'imagePaths' => $product?->images()->pluck('path', 'id')->all() ?? [],
        ])->title($product === null ? __('admin.products.create_title') : __('admin.products.edit_title', ['name' => $product->name]));
    }

    /**
     * Tabs of the form and the form fields each one holds (to mark tabs with errors).
     *
     * @return array<string, array{label: string, fields: list<string>}>
     */
    protected function tabs(): array
    {
        return [
            'main' => ['label' => __('admin.products.tab_main'), 'fields' => [
                'name', 'slug', 'vendor_id', 'category_id', 'tagline', 'description', 'deployment', 'platforms',
                'business_sizes', 'ui_languages', 'ui_languages_other', 'status', 'is_featured', 'video_url',
                'website_url', 'sort_order', 'published_at',
            ]],
            'pricing' => ['label' => __('admin.products.tab_pricing'), 'fields' => ['price_display', 'price_from', 'currency', 'price_period', 'editions']],
            'sales' => ['label' => __('admin.products.tab_sales'), 'fields' => ['sales_model', 'referral_url', 'revenue_share_percent', 'commercial_notes']],
            'features' => ['label' => __('admin.products.tab_features'), 'fields' => ['features']],
            'relations' => ['label' => __('admin.products.tab_relations'), 'fields' => [
                'industryIds', 'integrationIds', 'hardwareTypeIds', 'integrationNotes', 'hardwareNotes',
            ]],
            'media' => ['label' => __('admin.products.tab_media'), 'fields' => ['images', 'newImages', 'brochureUpload']],
            'seo' => ['label' => __('admin.products.tab_seo'), 'fields' => ['meta_title', 'meta_description']],
        ];
    }

    /**
     * @param  list<string>  $errorKeys  e.g. "form.editions.0.price"
     */
    protected function firstTabWithError(array $errorKeys): string
    {
        foreach ($this->tabs() as $key => $tab) {
            foreach ($errorKeys as $error) {
                foreach ($tab['fields'] as $field) {
                    if ($error === 'form.'.$field || str_starts_with($error, 'form.'.$field.'.')) {
                        return $key;
                    }
                }
            }
        }

        return 'main';
    }

    protected function product(): ?Product
    {
        return $this->productId === null ? null : Product::query()->findOrFail($this->productId);
    }
}
