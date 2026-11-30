<?php

namespace Tests\Feature;

use App\Enums\IntegrationType;
use App\Enums\Locale;
use App\Enums\PartnerLevel;
use App\Enums\ProductPriceDisplay;
use App\Models\Category;
use App\Models\Edition;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Integration;
use App\Models\Product;
use App\Models\Vendor;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_seeder_creates_reference_data(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->assertSame(
            ['pos', 'erp', 'accounting', 'wms', 'crm', 'e-commerce', 'horeca', 'pharmacy', 'bi-analytics', 'rsg-products'],
            Category::ordered()->pluck('slug')->all(),
        );
        $this->assertSame(8, Industry::count());
        $this->assertSame(9, HardwareType::count());
        $this->assertSame(8, FeatureGroup::count());
        $this->assertSame(0, Feature::count());
        $this->assertSame(['1c'], Integration::pluck('slug')->all());
        $this->assertSame(IntegrationType::Accounting, Integration::first()->type);
    }

    public function test_reference_data_has_names_in_every_locale(): void
    {
        $this->seed(CatalogSeeder::class);

        $models = Category::all()
            ->concat(Industry::all())
            ->concat(HardwareType::all())
            ->concat(FeatureGroup::all());

        foreach ($models as $model) {
            foreach (Locale::values() as $locale) {
                $this->assertNotSame('', $model->getTranslation('name', $locale, false), $model::class." #{$model->id} misses {$locale}");
            }
        }
    }

    public function test_catalog_seeder_is_idempotent(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->seed(CatalogSeeder::class);

        $this->assertSame(10, Category::count());
        $this->assertSame(8, Industry::count());
        $this->assertSame(9, HardwareType::count());
        $this->assertSame(8, FeatureGroup::count());
        $this->assertSame(1, Integration::count());
    }

    public function test_database_seeder_does_not_seed_demo_data(): void
    {
        config(['auth.first_admin' => ['name' => null, 'email' => null, 'password' => null]]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(10, Category::count());
        $this->assertSame(0, Vendor::count());
        $this->assertSame(0, Product::count());
    }

    public function test_demo_seeder_creates_labelled_demo_data_and_is_idempotent(): void
    {
        $this->seed(DemoCatalogSeeder::class);
        $this->seed(DemoCatalogSeeder::class);

        $this->assertSame(5, Vendor::count());
        $this->assertSame(14, Product::count());
        $this->assertSame(28, Edition::count());
        $this->assertSame(10, Category::count());

        Vendor::all()->each(fn (Vendor $vendor) => $this->assertStringStartsWith('[DEMO]', $vendor->name));
        Product::all()->each(function (Product $product): void {
            $this->assertStringStartsWith('[DEMO]', $product->name);

            if ($product->referral_url !== null) {
                $this->assertStringStartsWith('https://example.com/', $product->referral_url);
            }
        });
        Edition::all()->each(function (Edition $edition): void {
            $this->assertStringStartsWith('[DEMO]', $edition->name);
            $this->assertNull($edition->price);
        });

        $this->assertSame(14, Product::published()->count());
    }

    public function test_demo_seeder_exercises_every_price_and_sales_case(): void
    {
        $this->seed(DemoCatalogSeeder::class);

        $this->assertTrue(Product::where('price_display', ProductPriceDisplay::FromPrice)->where('currency', 'UZS')->exists());
        $this->assertTrue(Product::where('price_display', ProductPriceDisplay::FromPrice)->where('currency', 'USD')->exists());
        $this->assertTrue(Product::where('price_display', ProductPriceDisplay::OnRequest)->exists());
        $this->assertTrue(Product::where('price_display', ProductPriceDisplay::Hidden)->exists());
        $this->assertTrue(Product::where('sales_model', 'referral')->exists());
        $this->assertTrue(Product::where('status', 'coming_soon')->exists());
    }

    public function test_demo_seeder_shows_every_partner_level_on_the_vendor_list(): void
    {
        $this->seed(DemoCatalogSeeder::class);

        foreach (PartnerLevel::cases() as $level) {
            $vendor = Vendor::where('partner_level', $level)->first();

            $this->assertNotNull($vendor, $level->value.' has no demo vendor');
            $this->assertTrue($vendor->products()->published()->exists(), $vendor->slug.' has no published product');
        }

        $this->assertTrue(Vendor::whereNull('logo')->exists());
    }

    public function test_demo_seeder_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->app->make(DemoCatalogSeeder::class)->run();

        $this->assertSame(0, Vendor::count());
        $this->assertSame(0, Product::count());
    }
}
