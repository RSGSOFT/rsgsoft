<?php

namespace App\Actions\Admin\Catalog;

use App\Actions\Admin\Catalog\Concerns\FillsCatalogRecord;
use App\Models\FeatureGroup;
use App\Services\CatalogCache;

class SaveFeatureGroup
{
    use FillsCatalogRecord;

    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * @param  array<string, mixed>  $data  validated form data
     */
    public function handle(?FeatureGroup $featureGroup, array $data): FeatureGroup
    {
        $featureGroup ??= new FeatureGroup;

        $this->fillRecord($featureGroup, $data)->save();

        $this->catalogCache->invalidate();

        return $featureGroup;
    }
}
