<?php

namespace App\Actions\Admin\Catalog;

use App\Actions\Admin\Catalog\Concerns\FillsCatalogRecord;
use App\Models\Category;
use App\Services\CatalogCache;

class SaveCategory
{
    use FillsCatalogRecord;

    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * @param  array<string, mixed>  $data  validated form data
     */
    public function handle(?Category $category, array $data): Category
    {
        $category ??= new Category;

        $this->fillRecord($category, $data)->save();

        $this->catalogCache->invalidate();

        return $category;
    }
}
