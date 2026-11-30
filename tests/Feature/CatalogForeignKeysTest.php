<?php

namespace Tests\Feature;

use App\Enums\FeatureValue;
use App\Models\Category;
use App\Models\Edition;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Vendor;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogForeignKeysTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_with_products_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();

        $this->expectException(QueryException::class);

        $product->vendor->delete();
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();

        $this->expectException(QueryException::class);

        $product->category->delete();
    }

    public function test_soft_deleted_products_still_block_vendor_deletion(): void
    {
        $product = Product::factory()->create();
        $product->delete();

        $this->expectException(QueryException::class);

        Vendor::query()->whereKey($product->vendor_id)->delete();
    }

    public function test_feature_group_with_features_cannot_be_deleted(): void
    {
        $feature = Feature::factory()->create();

        $this->expectException(QueryException::class);

        FeatureGroup::query()->whereKey($feature->feature_group_id)->delete();
    }

    public function test_deleting_parent_category_makes_children_top_level(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->childOf($parent)->create();

        $parent->delete();

        $this->assertNull($child->fresh()->parent_id);
    }

    public function test_force_deleting_product_cascades_to_its_rows_and_detaches_leads(): void
    {
        $product = Product::factory()->create();
        ProductImage::factory()->for($product)->create();
        $edition = Edition::factory()->for($product)->create();
        $product->industries()->attach(Industry::factory()->create());
        $product->features()->attach(Feature::factory()->create(), ['value' => FeatureValue::Yes]);
        $lead = Lead::factory()->forEdition($edition)->create();

        $product->forceDelete();

        $this->assertSame(0, ProductImage::count());
        $this->assertSame(0, Edition::count());
        $this->assertSame(0, DB::table('industry_product')->count());
        $this->assertSame(0, DB::table('feature_product')->count());

        $lead->refresh();
        $this->assertNull($lead->product_id);
        $this->assertNull($lead->edition_id);
        $this->assertNotNull($lead->vendor_id);
    }

    public function test_soft_deleting_product_keeps_its_rows(): void
    {
        $product = Product::factory()->create();
        Edition::factory()->for($product)->create();

        $product->delete();

        $this->assertSame(1, Edition::count());
    }
}
