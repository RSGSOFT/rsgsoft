<?php

namespace App\Actions\Admin\Catalog;

use App\Actions\Admin\Catalog\Concerns\FillsCatalogRecord;
use App\Models\Integration;
use App\Services\CatalogCache;

class SaveIntegration
{
    use FillsCatalogRecord;

    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * @param  array<string, mixed>  $data  validated form data
     */
    public function handle(?Integration $integration, array $data): Integration
    {
        $integration ??= new Integration;

        $this->fillRecord($integration, $data)->save();

        $this->catalogCache->invalidate();

        return $integration;
    }
}
