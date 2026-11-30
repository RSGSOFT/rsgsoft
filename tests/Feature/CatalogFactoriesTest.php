<?php

namespace Tests\Feature;

use App\Enums\EditionPriceDisplay;
use App\Enums\LeadStatus;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Edition;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Integration;
use App\Models\Lead;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogFactoriesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string<Model>}>
     */
    public static function modelProvider(): array
    {
        return [
            'vendor' => [Vendor::class],
            'category' => [Category::class],
            'product' => [Product::class],
            'product image' => [ProductImage::class],
            'edition' => [Edition::class],
            'industry' => [Industry::class],
            'integration' => [Integration::class],
            'hardware type' => [HardwareType::class],
            'feature group' => [FeatureGroup::class],
            'feature' => [Feature::class],
            'lead' => [Lead::class],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('modelProvider')]
    public function test_factory_creates_a_valid_model(string $model): void
    {
        $records = $model::factory()->count(3)->create();

        $this->assertSame(3, $model::query()->count());
        $records->each(fn (Model $record) => $this->assertNotNull($record->fresh()));
    }

    public function test_product_states(): void
    {
        $this->assertSame(ProductStatus::Draft, Product::factory()->draft()->create()->fresh()->status);
        $this->assertSame(ProductStatus::ComingSoon, Product::factory()->comingSoon()->create()->fresh()->status);
        $this->assertSame(ProductStatus::Archived, Product::factory()->archived()->create()->fresh()->status);
        $this->assertTrue(Product::factory()->featured()->create()->fresh()->is_featured);
        $this->assertTrue(Product::factory()->scheduled()->create()->fresh()->published_at->isFuture());
    }

    public function test_edition_and_lead_states(): void
    {
        $this->assertSame(EditionPriceDisplay::Exact, Edition::factory()->exact()->create()->fresh()->price_display);
        $this->assertTrue(Edition::factory()->recommended()->create()->fresh()->is_recommended);

        $lead = Lead::factory()->withStatus(LeadStatus::Won)->withUtm()->sentToTelegram()->create()->fresh();
        $this->assertSame(LeadStatus::Won, $lead->status);
        $this->assertSame('google', $lead->utm['utm_source']);
        $this->assertNotNull($lead->telegram_sent_at);
        $this->assertArrayNotHasKey('ip_hash', $lead->toArray());
    }
}
