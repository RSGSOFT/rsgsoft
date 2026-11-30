<?php

namespace App\Actions\Admin\Catalog;

use App\Models\Product;
use App\Services\CatalogCache;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class RestoreProduct
{
    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * Bring a soft-deleted product back into the catalog.
     *
     * @throws ModelNotFoundException when the id is not a deleted product
     */
    public function handle(int $productId): Product
    {
        $product = Product::onlyTrashed()->findOrFail($productId);
        $product->restore();

        $this->catalogCache->invalidate();

        return $product;
    }
}
