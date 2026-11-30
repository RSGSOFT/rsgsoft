<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    /**
     * Real, generic catalog reference data. Demo vendors and products are in
     * DemoCatalogSeeder and are never seeded by default.
     */
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            IndustrySeeder::class,
            HardwareTypeSeeder::class,
            IntegrationSeeder::class,
            FeatureGroupSeeder::class,
        ]);
    }
}
