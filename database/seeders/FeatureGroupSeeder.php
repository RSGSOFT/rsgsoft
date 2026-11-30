<?php

namespace Database\Seeders;

use App\Models\FeatureGroup;
use Illuminate\Database\Seeder;

class FeatureGroupSeeder extends Seeder
{
    /**
     * Generic feature groups for the compare page. No individual features are
     * seeded: feature values must come from the owner.
     *
     * feature_groups has no slug column, so rows are matched on the English name.
     */
    public function run(): void
    {
        $groups = [
            ['uz' => 'Savdo va kassa', 'ru' => 'Продажи и касса', 'en' => 'Sales & checkout'],
            ['uz' => 'Tovarlar va ombor', 'ru' => 'Товары и склад', 'en' => 'Inventory & warehouse'],
            ['uz' => 'Xaridlar', 'ru' => 'Закупки', 'en' => 'Purchasing'],
            ['uz' => 'Mijozlar va sodiqlik', 'ru' => 'Клиенты и лояльность', 'en' => 'Customers & loyalty'],
            ['uz' => 'Moliya va buxgalteriya', 'ru' => 'Финансы и учёт', 'en' => 'Finance & accounting'],
            ['uz' => 'Hisobotlar va tahlil', 'ru' => 'Отчёты и аналитика', 'en' => 'Reports & analytics'],
            ['uz' => 'Integratsiyalar', 'ru' => 'Интеграции', 'en' => 'Integrations'],
            ['uz' => 'Boshqaruv va xavfsizlik', 'ru' => 'Администрирование и безопасность', 'en' => 'Administration & security'],
        ];

        $sortOrder = 0;

        foreach ($groups as $name) {
            $sortOrder += 10;

            $group = FeatureGroup::query()->where('name->en', $name['en'])->first() ?? new FeatureGroup;
            $group->fill(['name' => $name, 'sort_order' => $sortOrder])->save();
        }
    }
}
