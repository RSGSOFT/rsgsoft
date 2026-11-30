<?php

namespace App\Services;

use App\Models\Category;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

/**
 * Catalog data for the home page (home.md §4.4, §4.5, §4.7). Every list can be empty; the view hides its section then.
 *
 * Cached through CatalogCache as ids and plain arrays (models can't be cached). Featured products are cached as ids
 * only and loaded again with published(), so a draft or hidden product never shows even from a warm cache.
 */
class HomePage
{
    private const CACHE_TTL = 600;

    private const FEATURED_LIMIT = 6;

    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * Featured published products, ready for x-product-card (vendor, category and main image loaded).
     *
     * @return Collection<int, Product>
     */
    public function featured(): Collection
    {
        $ids = $this->catalogCache->remember('home:featured', self::CACHE_TTL, fn (): array => Product::query()
            ->published()->featured()->ordered()->limit(self::FEATURED_LIMIT)->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)->all());

        if ($ids === []) {
            return new Collection;
        }

        return Product::query()->forCard()->published()->whereIn('id', $ids)->ordered()->get();
    }

    /**
     * Top-level categories that have published products (their own or in sub-categories), with the product count.
     *
     * @return list<array{slug: string, name: string, count: int}>
     */
    public function categories(): array
    {
        return $this->catalogCache->remember('home:categories:'.app()->getLocale(), self::CACHE_TTL, function (): array {
            $counts = Product::query()->published()
                ->selectRaw('category_id, count(*) as aggregate')->groupBy('category_id')
                ->pluck('aggregate', 'category_id');
            $categories = Category::query()->active()->ordered()->get();
            $children = $categories->whereNotNull('parent_id')->groupBy('parent_id');
            $items = [];

            foreach ($categories->whereNull('parent_id') as $category) {
                $count = (int) $counts->get($category->getKey(), 0)
                    + $children->get($category->getKey(), collect())->sum(fn (Category $child): int => (int) $counts->get($child->getKey(), 0));

                if ($count > 0) {
                    $items[] = ['slug' => $category->slug, 'name' => (string) $category->name, 'count' => $count];
                }
            }

            return $items;
        });
    }

    /**
     * @return list<array{slug: string, name: string}>
     */
    public function industries(): array
    {
        return $this->catalogCache->remember('home:industries:'.app()->getLocale(), self::CACHE_TTL, fn (): array => Industry::query()
            ->ordered()->get()
            ->map(fn (Industry $industry): array => ['slug' => $industry->slug, 'name' => (string) $industry->name])
            ->all());
    }

    /**
     * @return list<array{slug: string, name: string}>
     */
    public function hardwareTypes(): array
    {
        return $this->catalogCache->remember('home:hardware:'.app()->getLocale(), self::CACHE_TTL, fn (): array => HardwareType::query()
            ->orderBy('id')->get()
            ->map(fn (HardwareType $type): array => ['slug' => $type->slug, 'name' => (string) $type->name])
            ->all());
    }
}
