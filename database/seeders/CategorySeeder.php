<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Initial software categories (requirements §4). Safe to run repeatedly.
     */
    public function run(): void
    {
        $categories = [
            'pos' => ['uz' => 'POS tizimlari', 'ru' => 'POS-системы', 'en' => 'POS'],
            'erp' => ['uz' => 'ERP tizimlari', 'ru' => 'ERP-системы', 'en' => 'ERP'],
            'accounting' => ['uz' => 'Buxgalteriya', 'ru' => 'Бухгалтерия', 'en' => 'Accounting'],
            'wms' => ['uz' => 'Ombor (WMS)', 'ru' => 'Склад (WMS)', 'en' => 'Warehouse (WMS)'],
            'crm' => ['uz' => 'CRM tizimlari', 'ru' => 'CRM-системы', 'en' => 'CRM'],
            'e-commerce' => ['uz' => 'Elektron tijorat', 'ru' => 'Электронная коммерция', 'en' => 'E-commerce'],
            'horeca' => ['uz' => 'HoReCa', 'ru' => 'HoReCa', 'en' => 'HoReCa'],
            'pharmacy' => ['uz' => 'Dorixona', 'ru' => 'Аптеки', 'en' => 'Pharmacy'],
            'bi-analytics' => ['uz' => 'BI va tahlil', 'ru' => 'BI и аналитика', 'en' => 'BI & Analytics'],
            'rsg-products' => ['uz' => 'RSG mahsulotlari', 'ru' => 'Продукты RSG', 'en' => 'RSG products'],
        ];

        $sortOrder = 0;

        foreach ($categories as $slug => $name) {
            $sortOrder += 10;

            Category::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'sort_order' => $sortOrder,
            ]);
        }
    }
}
