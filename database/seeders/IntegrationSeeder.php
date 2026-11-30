<?php

namespace Database\Seeders;

use App\Enums\IntegrationType;
use App\Models\Integration;
use Illuminate\Database\Seeder;

class IntegrationSeeder extends Seeder
{
    /**
     * Only integrations that are certain. Others are added by the owner in
     * the admin panel once confirmed (requirements §4: [to confirm]).
     */
    public function run(): void
    {
        Integration::updateOrCreate(['slug' => '1c'], [
            'name' => '1C',
            'type' => IntegrationType::Accounting,
        ]);
    }
}
