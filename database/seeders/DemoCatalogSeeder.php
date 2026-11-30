<?php

namespace Database\Seeders;

use App\Enums\BusinessSize;
use App\Enums\Currency;
use App\Enums\Deployment;
use App\Enums\FeatureValue;
use App\Enums\LicenseType;
use App\Enums\Market;
use App\Enums\PartnerLevel;
use App\Enums\Platform;
use App\Enums\PricePeriod;
use App\Enums\ProductPriceDisplay;
use App\Enums\ProductStatus;
use App\Enums\SalesModel;
use App\Models\Category;
use App\Models\Edition;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\CatalogCache;
use Illuminate\Database\Seeder;

/**
 * [DEMO] data for local layout work only. Not called by DatabaseSeeder.
 *
 * Run explicitly: php artisan db:seed --class=DemoCatalogSeeder
 * Refuses to run in production. Every name is prefixed with [DEMO]; no real
 * vendor names or claims. Prices are round sample figures on [DEMO] products only, so the priced filter, price sort,
 * every card variant and pagination (more than 12 products) can be exercised. Referral links use example.com.
 * Feature names are [DEMO] samples too; their values only exist so the compare page shows all five states.
 */
class DemoCatalogSeeder extends Seeder
{
    public const PREFIX = '[DEMO]';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('DemoCatalogSeeder does not run in production.');

            return;
        }

        $this->call(CatalogSeeder::class);

        $vendors = [
            'demo-vendor-a' => ['name' => 'Vendor A', 'market' => Market::Local, 'partner_level' => PartnerLevel::Reseller],
            'demo-vendor-b' => ['name' => 'Vendor B', 'market' => Market::Local, 'partner_level' => PartnerLevel::Referral],
            'demo-vendor-c' => ['name' => 'Vendor C', 'market' => Market::Global, 'partner_level' => PartnerLevel::Reseller],
            'demo-vendor-d' => ['name' => 'Vendor D', 'market' => Market::Local, 'partner_level' => PartnerLevel::OwnProduct],
            'demo-vendor-e' => ['name' => 'Vendor E', 'market' => Market::Global, 'partner_level' => PartnerLevel::CertifiedPartner],
        ];

        $sortOrder = 0;

        foreach ($vendors as $slug => $vendor) {
            $sortOrder += 10;

            Vendor::updateOrCreate(['slug' => $slug], [
                'name' => self::PREFIX.' '.$vendor['name'],
                'country' => null,
                'market' => $vendor['market'],
                'partner_level' => $vendor['partner_level'],
                'website_url' => null,
                'description' => $this->demoText('vendor'),
                'is_active' => true,
                'sort_order' => $sortOrder,
            ]);
        }

        $products = [
            'demo-pos-lite' => [
                'name' => 'POS Lite', 'vendor' => 'demo-vendor-a', 'category' => 'pos',
                'status' => ProductStatus::Active, 'featured' => true,
                'deployment' => [Deployment::Cloud], 'platforms' => [Platform::Android, Platform::Windows],
                'sizes' => [BusinessSize::Micro, BusinessSize::Small], 'industries' => ['retail', 'supermarkets'],
                'price' => ['100000', Currency::Uzs, PricePeriod::Month],
            ],
            'demo-retail-erp' => [
                'name' => 'Retail ERP', 'vendor' => 'demo-vendor-c', 'category' => 'erp',
                'status' => ProductStatus::Active, 'featured' => true,
                'deployment' => [Deployment::OnPremise, Deployment::Hybrid], 'platforms' => [Platform::Windows, Platform::Web],
                'sizes' => [BusinessSize::Medium, BusinessSize::Enterprise], 'industries' => ['retail', 'distribution', 'manufacturing'],
                'price' => ['1000', Currency::Usd, PricePeriod::OneTime],
            ],
            'demo-warehouse' => [
                'name' => 'Warehouse', 'vendor' => 'demo-vendor-b', 'category' => 'wms',
                'status' => ProductStatus::Active, 'featured' => false,
                'deployment' => [Deployment::Cloud], 'platforms' => [Platform::Web, Platform::Android],
                'sizes' => [BusinessSize::Small, BusinessSize::Medium], 'industries' => ['warehouse-logistics', 'distribution'],
                'referral' => true,
            ],
            'demo-restaurant' => [
                'name' => 'Restaurant', 'vendor' => 'demo-vendor-a', 'category' => 'horeca',
                'status' => ProductStatus::Active, 'featured' => false,
                'deployment' => [Deployment::Cloud], 'platforms' => [Platform::Android, Platform::Ios],
                'sizes' => [BusinessSize::Micro, BusinessSize::Small], 'industries' => ['horeca'],
                'hidden_price' => true,
            ],
            'demo-pharmacy' => [
                'name' => 'Pharmacy', 'vendor' => 'demo-vendor-b', 'category' => 'pharmacy',
                'status' => ProductStatus::ComingSoon, 'featured' => false,
                'deployment' => [Deployment::Hybrid], 'platforms' => [Platform::Windows],
                'sizes' => [BusinessSize::Small, BusinessSize::Medium], 'industries' => ['pharmacy'],
            ],
        ];

        foreach (range(1, 9) as $number) {
            $products['demo-sample-'.$number] = [
                'name' => 'Sample '.$number, 'vendor' => 'demo-vendor-'.['a', 'b', 'c', 'd', 'e'][$number % 5], 'category' => 'crm',
                'status' => ProductStatus::Active, 'featured' => false,
                'deployment' => [Deployment::Cloud], 'platforms' => [Platform::Web],
                'sizes' => [BusinessSize::Small], 'industries' => ['retail'],
                'price' => $number % 3 === 0 ? [(string) ($number * 100000), Currency::Uzs, PricePeriod::Year] : null,
            ];
        }

        $sortOrder = 0;

        foreach ($products as $slug => $data) {
            $sortOrder += 10;

            $product = Product::withTrashed()->updateOrCreate(['slug' => $slug], [
                'vendor_id' => Vendor::where('slug', $data['vendor'])->value('id'),
                'category_id' => Category::where('slug', $data['category'])->value('id'),
                'name' => self::PREFIX.' '.$data['name'],
                'tagline' => $this->demoText('tagline'),
                'description' => $this->demoText('product'),
                'deployment' => $data['deployment'],
                'platforms' => $data['platforms'],
                'business_sizes' => $data['sizes'],
                'ui_languages' => ['uz', 'ru', 'en'],
                'price_display' => match (true) {
                    isset($data['price']) => ProductPriceDisplay::FromPrice,
                    isset($data['hidden_price']) => ProductPriceDisplay::Hidden,
                    default => ProductPriceDisplay::OnRequest,
                },
                'price_from' => $data['price'][0] ?? null,
                'currency' => $data['price'][1] ?? Currency::Uzs,
                'price_period' => $data['price'][2] ?? null,
                'sales_model' => isset($data['referral']) ? SalesModel::Referral : SalesModel::LicenseResale,
                'referral_url' => isset($data['referral']) ? 'https://example.com/ref/demo' : null,
                'status' => $data['status'],
                'is_featured' => $data['featured'],
                'sort_order' => $sortOrder,
                'published_at' => null,
            ]);

            $product->industries()->sync(
                Industry::whereIn('slug', $data['industries'])->pluck('id'),
            );

            foreach (['start' => 'Start', 'business' => 'Business'] as $editionSlug => $editionName) {
                Edition::updateOrCreate(['product_id' => $product->id, 'slug' => $editionSlug], [
                    'name' => self::PREFIX.' '.$editionName,
                    'description' => $this->demoText('edition'),
                    'license_type' => LicenseType::Subscription,
                    'price_display' => 'on_request',
                    'price' => null,
                    'is_recommended' => $editionSlug === 'business',
                    'sort_order' => $editionSlug === 'start' ? 10 : 20,
                ]);
            }
        }

        $this->seedFeatures();

        app(CatalogCache::class)->invalidate();
    }

    /**
     * Compare demo: open ?p=demo-pos-lite,demo-retail-erp,demo-warehouse for yes, partial, addon, no and unknown (no row).
     * The last feature belongs to a product outside that list, so its row and group stay hidden there.
     */
    private function seedFeatures(): void
    {
        $groups = FeatureGroup::query()->ordered()->take(3)->get();

        $features = [
            1 => [0, ['demo-pos-lite' => FeatureValue::Yes, 'demo-retail-erp' => FeatureValue::Yes, 'demo-warehouse' => FeatureValue::Partial]],
            2 => [0, ['demo-pos-lite' => FeatureValue::Addon, 'demo-retail-erp' => FeatureValue::No]],
            3 => [1, ['demo-pos-lite' => FeatureValue::Partial, 'demo-retail-erp' => FeatureValue::Yes, 'demo-warehouse' => FeatureValue::Yes]],
            4 => [1, ['demo-pos-lite' => FeatureValue::No, 'demo-warehouse' => FeatureValue::Addon]],
            5 => [2, ['demo-restaurant' => FeatureValue::Yes]],
        ];

        $values = [];

        foreach ($features as $number => [$group, $productValues]) {
            $feature = Feature::updateOrCreate(['slug' => 'demo-feature-'.$number], [
                'feature_group_id' => $groups[$group]->id,
                'name' => [
                    'uz' => self::PREFIX.' Namuna imkoniyat '.$number,
                    'ru' => self::PREFIX.' Пример возможности '.$number,
                    'en' => self::PREFIX.' Sample feature '.$number,
                ],
                'sort_order' => $number * 10,
            ]);

            foreach ($productValues as $slug => $value) {
                $values[$slug][$feature->id] = [
                    'value' => $value,
                    'note' => $value === FeatureValue::Addon ? $this->demoText('feature note') : null,
                ];
            }
        }

        foreach ($values as $slug => $productValues) {
            Product::where('slug', $slug)->firstOrFail()->features()->sync($productValues);
        }
    }

    /**
     * @return array<string, string>
     */
    private function demoText(string $kind): array
    {
        return [
            'uz' => self::PREFIX." Sahifa dizaynini tekshirish uchun namuna matn ({$kind}).",
            'ru' => self::PREFIX." Пример текста для проверки вёрстки ({$kind}).",
            'en' => self::PREFIX." Sample text for layout testing ({$kind}).",
        ];
    }
}
