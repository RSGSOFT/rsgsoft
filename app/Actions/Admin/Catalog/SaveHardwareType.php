<?php

namespace App\Actions\Admin\Catalog;

use App\Actions\Admin\Catalog\Concerns\FillsCatalogRecord;
use App\Models\HardwareType;
use App\Services\CatalogCache;

class SaveHardwareType
{
    use FillsCatalogRecord;

    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * @param  array<string, mixed>  $data  validated form data
     */
    public function handle(?HardwareType $hardwareType, array $data): HardwareType
    {
        $hardwareType ??= new HardwareType;

        $this->fillRecord($hardwareType, $data)->save();

        $this->catalogCache->invalidate();

        return $hardwareType;
    }
}
