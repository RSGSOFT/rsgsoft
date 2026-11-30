<?php

namespace App\Actions\Admin;

use App\Actions\Admin\Catalog\Concerns\FillsCatalogRecord;
use App\Models\SiteSetting;

class SaveSiteSettings
{
    use FillsCatalogRecord;

    /**
     * @param  array<string, mixed>  $data  validated form data
     */
    public function handle(array $data): SiteSetting
    {
        $settings = SiteSetting::current();

        $this->fillRecord($settings, $data)->save();

        return $settings;
    }
}
