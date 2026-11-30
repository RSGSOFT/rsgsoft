<?php

namespace App\Actions\Admin\Catalog;

use App\Actions\Admin\Catalog\Concerns\FillsCatalogRecord;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Services\CatalogCache;

class SaveFeature
{
    use FillsCatalogRecord;

    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * Create or update a feature inside its group (the group comes from the screen, never from input).
     *
     * @param  array<string, mixed>  $data  validated form data
     */
    public function handle(FeatureGroup $group, ?Feature $feature, array $data): Feature
    {
        $feature ??= new Feature;

        $this->fillRecord($feature, $data);
        $feature->feature_group_id = $group->getKey();
        $feature->save();

        $this->catalogCache->invalidate();

        return $feature;
    }
}
