<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPublishedScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_and_coming_soon_products_are_published(): void
    {
        $active = Product::factory()->create();
        $comingSoon = Product::factory()->comingSoon()->create();
        $noDate = Product::factory()->unscheduled()->create();

        $ids = Product::published()->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$active->id, $comingSoon->id, $noDate->id], $ids);
        $this->assertTrue($active->isPublished());
        $this->assertTrue($noDate->isPublished());
    }

    public function test_draft_and_archived_products_are_not_published(): void
    {
        $draft = Product::factory()->draft()->create();
        $archived = Product::factory()->archived()->create();

        $this->assertSame(0, Product::published()->count());
        $this->assertFalse($draft->isPublished());
        $this->assertFalse($archived->isPublished());
    }

    public function test_products_with_future_publish_date_are_not_published(): void
    {
        $scheduled = Product::factory()->scheduled()->create();

        $this->assertSame(0, Product::published()->count());
        $this->assertFalse($scheduled->isPublished());

        $this->travel(8)->days();

        $this->assertSame(1, Product::published()->count());
    }

    public function test_products_of_inactive_vendor_or_category_are_not_published(): void
    {
        Product::factory()->for(Vendor::factory()->inactive())->create();
        Product::factory()->for(Category::factory()->inactive())->create();

        $this->assertSame(0, Product::published()->count());
    }

    public function test_products_in_a_sub_category_of_an_inactive_parent_are_not_published(): void
    {
        $parent = Category::factory()->inactive()->create();
        $child = Category::factory()->childOf($parent)->create();
        Product::factory()->for($child)->create();

        $this->assertSame(0, Product::published()->count());
    }

    public function test_products_in_a_sub_category_of_an_active_parent_are_published(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->childOf($parent)->create();
        $product = Product::factory()->for($child)->create();

        $this->assertSame([$product->id], Product::published()->pluck('id')->all());
    }

    public function test_products_in_a_top_level_category_are_published(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();

        $this->assertNull($category->parent_id);
        $this->assertSame([$product->id], Product::published()->pluck('id')->all());
    }

    public function test_soft_deleted_products_are_not_published(): void
    {
        Product::factory()->create()->delete();

        $this->assertSame(0, Product::published()->count());
        $this->assertSame(1, Product::withTrashed()->count());
    }

    public function test_featured_and_ordered_scopes(): void
    {
        $second = Product::factory()->featured()->create(['sort_order' => 2]);
        $first = Product::factory()->featured()->create(['sort_order' => 1]);
        Product::factory()->create();

        $this->assertSame([$first->id, $second->id], Product::published()->featured()->ordered()->pluck('id')->all());
    }
}
