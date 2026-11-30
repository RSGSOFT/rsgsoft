<?php

namespace Database\Seeders;

use App\Models\Industry;
use Illuminate\Database\Seeder;

class IndustrySeeder extends Seeder
{
    /**
     * Initial industries (requirements §4). Safe to run repeatedly.
     */
    public function run(): void
    {
        $industries = [
            'retail' => ['uz' => 'Chakana savdo', 'ru' => 'Розничная торговля', 'en' => 'Retail'],
            'supermarkets' => ['uz' => 'Supermarketlar', 'ru' => 'Супермаркеты', 'en' => 'Supermarkets'],
            'warehouse-logistics' => ['uz' => 'Ombor va logistika', 'ru' => 'Склад и логистика', 'en' => 'Warehouse & logistics'],
            'pharmacy' => ['uz' => 'Dorixonalar', 'ru' => 'Аптеки', 'en' => 'Pharmacy'],
            'horeca' => ['uz' => 'HoReCa', 'ru' => 'HoReCa', 'en' => 'HoReCa'],
            'manufacturing' => ['uz' => 'Ishlab chiqarish', 'ru' => 'Производство', 'en' => 'Manufacturing'],
            'distribution' => ['uz' => 'Distribyutsiya', 'ru' => 'Дистрибуция', 'en' => 'Distribution'],
            'services' => ['uz' => 'Xizmatlar', 'ru' => 'Услуги', 'en' => 'Services'],
        ];

        $sortOrder = 0;

        foreach ($industries as $slug => $name) {
            $sortOrder += 10;

            Industry::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'sort_order' => $sortOrder,
            ]);
        }
    }
}
