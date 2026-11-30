<?php

namespace App\Actions\Admin\Catalog;

use App\Actions\Admin\Catalog\Concerns\FillsCatalogRecord;
use App\Models\Industry;
use App\Services\CatalogCache;

class SaveIndustry
{
    use FillsCatalogRecord;

    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * @param  array<string, mixed>  $data  validated form data
     */
    public function handle(?Industry $industry, array $data): Industry
    {
        $industry ??= new Industry;

        $this->fillRecord($industry, $data)->save();

        $this->catalogCache->invalidate();

        return $industry;
    }
}
