<?php

namespace Tests\Feature;

use App\Enums\EditionPriceDisplay;
use App\Enums\ProductPriceDisplay;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Services\ThumbnailGenerator;
use Database\Seeders\MoySkladSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MoySkladSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->mock(ThumbnailGenerator::class)->shouldReceive('forProductImage')->andReturnTrue();
    }

    public function test_it_adds_the_corporate_plan_on_request_with_1c_and_banks(): void
    {
        $this->seed(MoySkladSeeder::class);

        $product = Product::where('slug', MoySkladSeeder::SLUG)->firstOrFail();
        $plan = $product->editions()->sole();

        $this->assertSame('corporate', $plan->slug);
        $this->assertSame(EditionPriceDisplay::OnRequest, $plan->price_display);
        $this->assertNull($plan->price);
        $this->assertSame(['users' => 10, 'stores' => 5, 'terminals' => null], $plan->limits);
        $this->assertSame(['1c', 'banks'], $product->integrations()->pluck('slug')->sort()->values()->all());

        $html = $this->get('/ru/products/moysklad')->assertOk()->getContent();
        $this->assertStringContainsString('Адресное хранение', $html);
        $this->assertStringContainsString('1С:Бухгалтерия, двусторонняя', $html);
    }

    public function test_it_adds_a_published_product_with_price_on_request(): void
    {
        $this->seed(MoySkladSeeder::class);

        $product = Product::published()->where('slug', MoySkladSeeder::SLUG)->firstOrFail();

        $this->assertSame(ProductStatus::Active, $product->status);
        $this->assertSame(ProductPriceDisplay::OnRequest, $product->price_display);
        $this->assertSame(['distribution', 'retail'], $product->industries()->pluck('slug')->sort()->values()->all());
        $this->assertNull($product->platforms);
        $this->assertNull($product->ui_languages);
        $this->assertNull($product->vendor->logo);
        $this->assertNull($product->vendor->country);
    }

    public function test_it_stores_the_eight_approved_images_with_alt_text(): void
    {
        $this->seed(MoySkladSeeder::class);

        $images = Product::where('slug', MoySkladSeeder::SLUG)->firstOrFail()->images()->orderBy('sort_order')->get();

        $this->assertCount(8, $images);
        $this->assertStringEndsWith('moysklad-5.jpg', $images->first()->path);

        foreach ($images as $image) {
            Storage::disk('public')->assertExists($image->path);
            $this->assertNotSame('', $image->getTranslation('alt', 'uz'));
        }
    }

    public function test_page_opens_in_every_locale_without_russian_only_claims(): void
    {
        $this->seed(MoySkladSeeder::class);

        foreach (['uz', 'ru', 'en'] as $locale) {
            $html = $this->get("/{$locale}/products/moysklad")->assertOk()->getContent();

            foreach (['54-ФЗ', 'ФЗ-54', 'FLAG-UZ', 'PLACEHOLDER: ', '1С:', '1C:', 'фискальн', 'fiscal', 'fiskal'] as $claim) {
                $description = (string) Product::where('slug', 'moysklad')->first()->getTranslation('description', $locale);
                $this->assertStringNotContainsString($claim, $description, $locale);
            }

            $this->assertStringContainsString('<h1', $html);
        }
    }

    public function test_a_repeat_run_keeps_admin_edits(): void
    {
        $this->seed(MoySkladSeeder::class);
        Product::where('slug', MoySkladSeeder::SLUG)->update(['name' => 'МойСклад']);

        $this->seed(MoySkladSeeder::class);

        $product = Product::where('slug', MoySkladSeeder::SLUG)->firstOrFail();

        $this->assertSame('МойСклад', $product->name);
        $this->assertSame(1, Product::where('slug', MoySkladSeeder::SLUG)->count());
        $this->assertSame(1, $product->editions()->count());
        $this->assertSame(2, $product->integrations()->count());
        $this->assertSame(8, $product->images()->count());
    }
}
