<?php

namespace Tests\Feature;

use App\Enums\BusinessSize;
use App\Enums\Deployment;
use App\Enums\FeatureValue;
use App\Enums\Platform;
use App\Models\Category;
use App\Models\Edition;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Models\FeatureProduct;
use App\Models\HardwareType;
use App\Models\HardwareTypeProduct;
use App\Models\Industry;
use App\Models\Integration;
use App\Models\IntegrationProduct;
use App\Models\Lead;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Tests\TestCase;

class CatalogRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_and_category_have_products_and_back(): void
    {
        $product = Product::factory()->create();

        $this->assertTrue($product->vendor->products->first()->is($product));
        $this->assertTrue($product->category->products->first()->is($product));
    }

    public function test_category_parent_and_children(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->childOf($parent)->create();

        $this->assertTrue($child->parent->is($parent));
        $this->assertTrue($parent->children->first()->is($child));
        $this->assertSame([$parent->id], Category::topLevel()->pluck('id')->all());
    }

    public function test_categories_allow_only_one_level_of_nesting(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->childOf($parent)->create();

        $this->expectException(InvalidArgumentException::class);

        Category::factory()->childOf($child)->create();
    }

    public function test_a_category_with_children_cannot_become_a_child(): void
    {
        $parent = Category::factory()->create();
        Category::factory()->childOf($parent)->create();
        $other = Category::factory()->create();

        $this->expectException(InvalidArgumentException::class);

        $parent->update(['parent_id' => $other->id]);
    }

    public function test_product_images_and_editions_are_ordered(): void
    {
        $product = Product::factory()->create();
        $second = ProductImage::factory()->for($product)->create(['sort_order' => 2]);
        $first = ProductImage::factory()->for($product)->create(['sort_order' => 1]);
        $planB = Edition::factory()->for($product)->create(['sort_order' => 20]);
        $planA = Edition::factory()->for($product)->create(['sort_order' => 10]);

        $this->assertSame([$first->id, $second->id], $product->images->pluck('id')->all());
        $this->assertSame([$planA->id, $planB->id], $product->editions->pluck('id')->all());
        $this->assertTrue($first->product->is($product));
        $this->assertTrue($planA->product->is($product));
    }

    public function test_edition_slug_is_unique_per_product_only(): void
    {
        $productA = Product::factory()->create();
        $productB = Product::factory()->create();
        Edition::factory()->for($productA)->create(['slug' => 'start']);
        Edition::factory()->for($productB)->create(['slug' => 'start']);

        $this->expectException(UniqueConstraintViolationException::class);

        Edition::factory()->for($productA)->create(['slug' => 'start']);
    }

    public function test_edition_limits_are_read_as_nullable_ints(): void
    {
        $edition = Edition::factory()->create(['limits' => ['users' => '10', 'stores' => null]]);

        $this->assertSame(10, $edition->fresh()->limit('users'));
        $this->assertNull($edition->limit('stores'));
        $this->assertNull($edition->limit('terminals'));
    }

    public function test_industries_are_many_to_many(): void
    {
        $product = Product::factory()->create();
        $industry = Industry::factory()->create();
        $product->industries()->attach($industry);

        $this->assertTrue($product->industries->first()->is($industry));
        $this->assertTrue($industry->products->first()->is($product));
    }

    public function test_integration_pivot_uses_custom_model_with_translatable_note(): void
    {
        $product = Product::factory()->create();
        $integration = Integration::factory()->create();
        $product->integrations()->attach($integration, ['note' => ['uz' => 'Eslatma', 'ru' => 'Заметка', 'en' => 'Note']]);

        $pivot = $product->integrations()->first()->pivot;

        $this->assertInstanceOf(IntegrationProduct::class, $pivot);
        $this->assertSame('Заметка', $pivot->getTranslation('note', 'ru'));
        $this->assertTrue($integration->products->first()->is($product));
    }

    public function test_hardware_pivot_uses_custom_model_with_translatable_note(): void
    {
        $product = Product::factory()->create();
        $type = HardwareType::factory()->create();
        $product->hardwareTypes()->attach($type, ['note' => ['en' => 'Supported models: [PLACEHOLDER]']]);

        $pivot = $type->products()->first()->pivot;

        $this->assertInstanceOf(HardwareTypeProduct::class, $pivot);
        $this->assertSame('Supported models: [PLACEHOLDER]', $pivot->getTranslation('note', 'en'));
    }

    public function test_feature_pivot_casts_value_and_translates_note(): void
    {
        $product = Product::factory()->create();
        $feature = Feature::factory()->create();
        $product->features()->attach($feature, ['value' => FeatureValue::Addon, 'note' => ['en' => 'Paid module']]);

        $pivot = $product->features()->first()->pivot;

        $this->assertInstanceOf(FeatureProduct::class, $pivot);
        $this->assertSame(FeatureValue::Addon, $pivot->value);
        $this->assertSame('Paid module', $pivot->getTranslation('note', 'en'));
        $this->assertTrue($feature->products->first()->is($product));
    }

    public function test_feature_group_has_ordered_features(): void
    {
        $group = FeatureGroup::factory()->create();
        $late = Feature::factory()->for($group, 'group')->create(['sort_order' => 5]);
        $early = Feature::factory()->for($group, 'group')->create(['sort_order' => 1]);

        $this->assertSame([$early->id, $late->id], $group->features->pluck('id')->all());
        $this->assertTrue($early->group->is($group));
    }

    public function test_lead_belongs_to_product_edition_and_vendor(): void
    {
        $edition = Edition::factory()->create();
        $lead = Lead::factory()->forEdition($edition)->create();

        $this->assertTrue($lead->edition->is($edition));
        $this->assertTrue($lead->product->is($edition->product));
        $this->assertTrue($lead->vendor->is($edition->product->vendor));
        $this->assertTrue($edition->leads->first()->is($lead));
        $this->assertTrue($edition->product->leads->first()->is($lead));
        $this->assertTrue($edition->product->vendor->leads->first()->is($lead));
    }

    public function test_lead_keeps_soft_deleted_product(): void
    {
        $lead = Lead::factory()->forProduct()->create();
        $lead->product->delete();

        $this->assertNotNull($lead->fresh()->product);
        $this->assertTrue($lead->fresh()->product->trashed());
    }

    public function test_lead_status_is_not_mass_assignable(): void
    {
        $lead = new Lead(['status' => 'won', 'telegram_sent_at' => now(), 'manager_note' => 'x']);

        $this->assertNull($lead->getAttributes()['telegram_sent_at'] ?? null);
        $this->assertNull($lead->getAttributes()['manager_note'] ?? null);
        $this->assertSame('new', $lead->getAttributes()['status']);
    }

    public function test_product_json_arrays_are_enum_collections(): void
    {
        $product = Product::factory()->create([
            'deployment' => [Deployment::Cloud, 'hybrid'],
            'platforms' => [Platform::Android],
            'business_sizes' => [BusinessSize::Small],
            'ui_languages' => ['uz', 'ru', 'kk'],
        ])->fresh();

        $this->assertInstanceOf(Collection::class, $product->deployment);
        $this->assertEquals([Deployment::Cloud, Deployment::Hybrid], $product->deployment->all());
        $this->assertTrue($product->platforms->contains(Platform::Android));
        $this->assertTrue($product->business_sizes->contains(BusinessSize::Small));
        $this->assertSame(['uz', 'ru', 'kk'], $product->ui_languages);
        $this->assertSame(1, Product::whereJsonContains('deployment', 'hybrid')->count());
    }

    public function test_product_price_is_stored_as_decimal_string(): void
    {
        $product = Product::factory()->fromPrice('1200000')->create()->fresh();

        $this->assertSame('1200000.00', $product->price_from);
    }

    public function test_active_and_ordered_scopes(): void
    {
        $b = Vendor::factory()->create(['sort_order' => 2]);
        $a = Vendor::factory()->create(['sort_order' => 1]);
        Vendor::factory()->inactive()->create(['sort_order' => 0]);
        Category::factory()->inactive()->create();

        $this->assertSame([$a->id, $b->id], Vendor::active()->ordered()->pluck('id')->all());
        $this->assertSame(0, Category::active()->count());
        $this->assertInstanceOf(EloquentCollection::class, Industry::ordered()->get());
    }
}
