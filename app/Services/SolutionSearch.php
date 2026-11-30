<?php

namespace App\Services;

use App\Enums\Currency;
use App\Enums\ProductPriceDisplay;
use App\Enums\ProductStatus;
use App\Enums\SolutionSort;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * The solutions list and category pages: filters (OR inside a group, AND between groups), sort and pagination.
 *
 * Only Product::published() is ever listed. The ordered ids of a result set are cached as a plain array through
 * CatalogCache (config cache.serializable_classes is false, so models can't be cached); the products of the current
 * page are then loaded with what the card shows, so the query count does not depend on the number of products.
 */
class SolutionSearch
{
    public const PER_PAGE = 12;

    public const CACHE_TTL = 600;

    public const NOINDEX = 'noindex,follow';

    public function __construct(
        private CatalogCache $catalogCache,
        private SolutionFilterOptions $options,
    ) {}

    /**
     * URL of the category page for "?category=pos" on the list, keeping the other params. Null for an unknown value.
     *
     * @param  array<array-key, mixed>  $query
     */
    public function categoryRedirect(array $query): ?string
    {
        $slug = Arr::first(Arr::wrap($query['category'] ?? null));

        if (! is_string($slug)) {
            return null;
        }

        $category = Category::query()->with('parent')->where('slug', $slug)->first();

        if ($category === null || ! $category->isPublic()) {
            return null;
        }

        $rest = Arr::query(Arr::except($query, 'category'));

        return route('solutions.category', ['category' => $category->slug]).($rest === '' ? '' : '?'.$rest);
    }

    /**
     * @param  array<array-key, mixed>  $query  raw query string
     */
    public function listing(array $query, ?Category $category): SolutionListing
    {
        $known = $this->options->known();
        $filters = SolutionFilters::fromQuery($query, array_keys($known['industry']), array_keys($known['vendor']));
        $baseUrl = $this->baseUrl($category);

        $ids = $this->matchingIds($filters, $category);
        $products = $this->page($ids, $filters, $baseUrl);

        return new SolutionListing(
            products: $products,
            category: $category?->loadMissing('parent'),
            filters: $filters,
            filterPanel: $this->options->panel($category, $filters),
            activeFilters: $this->activeFilters($filters, $baseUrl),
            sortLinks: $this->sortLinks($filters, $baseUrl),
            categoryRail: $this->categoryRail($filters, $category),
            childRail: $this->childRail($filters, $category),
            baseUrl: $baseUrl,
            canonical: $filters->isCustomized() ? $baseUrl : $filters->url($baseUrl, null),
            robots: $filters->isCustomized() ? self::NOINDEX : null,
            emptyState: $ids === [] ? $this->emptyState($filters, $category) : null,
            lastPageUrl: $filters->withPage($products->lastPage())->url($baseUrl),
        );
    }

    /**
     * One page of a vendor's published products, in the default list order. Only the page is read from the query, and
     * the vendor stays out of the links: the URL of the vendor page already says which vendor it is.
     *
     * @param  array<array-key, mixed>  $query  raw query string
     * @return LengthAwarePaginator<int, Product>
     */
    public function forVendor(Vendor $vendor, array $query, string $baseUrl): LengthAwarePaginator
    {
        $filters = SolutionFilters::fromQuery(
            ['vendor' => $vendor->slug, 'page' => $query['page'] ?? null],
            [],
            [$vendor->slug],
        );

        return $this->paginate($this->matchingIds($filters, null), $filters->page, $baseUrl)->fragment('results');
    }

    /**
     * Ordered ids of every matching product, cached per category and normalized selection.
     *
     * @return list<int>
     */
    public function matchingIds(SolutionFilters $filters, ?Category $category): array
    {
        $context = $category === null ? 'all' : (string) $category->getKey();

        return $this->catalogCache->remember(
            'solutions:ids:'.$context.':'.$filters->resultHash(),
            self::CACHE_TTL,
            fn (): array => $this->query($filters, $category)->pluck('id')->map(fn (mixed $id): int => (int) $id)->all(),
        );
    }

    /**
     * @return Builder<Product>
     */
    private function query(SolutionFilters $filters, ?Category $category): Builder
    {
        $query = Product::query()->published();

        if ($category !== null) {
            $query->inCategoryTree($category);
        }

        $this->applyFilters($query, $filters);
        $this->applySort($query, $filters->sort);

        return $query;
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applyFilters(Builder $query, SolutionFilters $filters): void
    {
        if ($industries = $filters->values('industry')) {
            $query->whereHas('industries', fn (Builder $query) => $query->whereIn('slug', $industries));
        }

        $this->whereJsonContainsAny($query, 'business_sizes', $filters->values('size'));
        $this->whereJsonContainsAny($query, 'deployment', $filters->values('deployment'));
        $this->whereJsonContainsAny($query, 'platforms', $filters->values('platform'));

        if ($vendors = $filters->values('vendor')) {
            $query->whereHas('vendor', fn (Builder $query) => $query->whereIn('slug', $vendors));
        }

        if ($markets = $filters->values('market')) {
            $query->whereHas('vendor', fn (Builder $query) => $query->whereIn('market', $markets));
        }

        if ($filters->priced) {
            $query->where('status', ProductStatus::Active)
                ->where('price_display', ProductPriceDisplay::FromPrice)
                ->where('price_from', '>', 0);
        }
    }

    /**
     * @param  Builder<Product>  $query
     * @param  list<string>  $values
     */
    private function whereJsonContainsAny(Builder $query, string $column, array $values): void
    {
        if ($values === []) {
            return;
        }

        $query->where(function (Builder $query) use ($column, $values): void {
            foreach ($values as $value) {
                $query->orWhereJsonContains($column, $value);
            }
        });
    }

    /**
     * Spec §4.6. Price: UZS asc, USD asc, on request, hidden, coming_soon, with featured order inside the last three.
     * A from_price product without a valid price counts as on request, as PriceFormatter shows it.
     * Currencies stay apart and periods are ignored: nothing is computed.
     *
     * @param  Builder<Product>  $query
     */
    private function applySort(Builder $query, SolutionSort $sort): void
    {
        match ($sort) {
            SolutionSort::Featured => $this->orderByFeatured($query),
            SolutionSort::Name => $query->orderByRaw('LOWER(name) asc')->orderBy('id'),
            SolutionSort::Price => $this->orderByFeatured($this->orderByPrice($query)),
        };
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function orderByPrice(Builder $query): Builder
    {
        $active = ProductStatus::Active->value;
        $priced = "status = '{$active}' and price_display = '".ProductPriceDisplay::FromPrice->value."' and price_from > 0";

        return $query
            ->orderByRaw(
                "case
                    when {$priced} and currency = ? then 1
                    when {$priced} and currency = ? then 2
                    when status = ? and price_display = ? then 4
                    when status = ? then 3
                    else 5
                end asc",
                [Currency::Uzs->value, Currency::Usd->value, $active, ProductPriceDisplay::Hidden->value, $active],
            )
            ->orderByRaw("case when {$priced} then price_from else 0 end asc");
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function orderByFeatured(Builder $query): Builder
    {
        return $query
            ->orderByRaw('case when status = ? then 0 else 1 end asc', [ProductStatus::Active->value])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id');
    }

    /**
     * @param  list<int>  $ids
     * @return LengthAwarePaginator<int, Product>
     */
    private function page(array $ids, SolutionFilters $filters, string $baseUrl): LengthAwarePaginator
    {
        return $this->paginate($ids, $filters->page, $baseUrl)
            ->appends($filters->withPage(1)->toQuery())
            ->fragment('results');
    }

    /**
     * @param  list<int>  $ids
     * @return LengthAwarePaginator<int, Product>
     */
    private function paginate(array $ids, int $page, string $baseUrl): LengthAwarePaginator
    {
        $pageIds = array_slice($ids, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

        return new LengthAwarePaginator($this->products($pageIds), count($ids), self::PER_PAGE, $page, [
            'path' => $baseUrl,
            'pageName' => 'page',
        ]);
    }

    /**
     * Products of one page, in the given order.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Product>
     */
    private function products(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        $positions = array_flip($ids);

        return Product::query()->published()->forCard()->whereKey($ids)->get()
            ->sortBy(fn (Product $product): int => $positions[$product->getKey()])
            ->values()
            ->toBase();
    }

    /**
     * @return list<array{group: string, value: string, label: string, url: string}>
     */
    private function activeFilters(SolutionFilters $filters, string $baseUrl): array
    {
        $chips = [];

        foreach ($filters->selected as $group => $values) {
            foreach ($values as $value) {
                $chips[] = [
                    'group' => $group,
                    'value' => $value,
                    'label' => $this->options->label($group, $value),
                    'url' => $filters->without($group, $value)->url($baseUrl),
                ];
            }
        }

        if ($filters->priced) {
            $chips[] = [
                'group' => SolutionFilters::PRICED,
                'value' => '1',
                'label' => __('catalog.filter.priced'),
                'url' => $filters->without(SolutionFilters::PRICED)->url($baseUrl),
            ];
        }

        return $chips;
    }

    /**
     * @return list<array{value: string, label: string, url: string, current: bool}>
     */
    private function sortLinks(SolutionFilters $filters, string $baseUrl): array
    {
        return array_map(fn (SolutionSort $sort): array => [
            'value' => $sort->value,
            'label' => $sort->label(),
            'url' => $filters->withSort($sort)->url($baseUrl),
            'current' => $sort === $filters->sort,
        ], SolutionSort::cases());
    }

    /**
     * Rail links keep the other filters and drop the page. With fewer than two categories the rail is not rendered.
     *
     * @return ?array{all: array{url: string, current: bool}, items: list<array{slug: string, name: string, url: string, current: bool}>}
     */
    private function categoryRail(SolutionFilters $filters, ?Category $category): ?array
    {
        $rail = $this->options->rail();

        if (count($rail) < 2) {
            return null;
        }

        $currentId = $category === null ? null : (int) ($category->parent_id ?? $category->getKey());

        return [
            'all' => ['url' => $filters->withPage(1)->url($this->baseUrl(null), null), 'current' => $category === null],
            'items' => array_map(
                fn (array $item): array => $this->railLink($item, $filters, $item['id'] === $currentId),
                $rail,
            ),
        ];
    }

    /**
     * Second rail: the children of the current category, or its siblings on a child page.
     *
     * @return list<array{slug: string, name: string, url: string, current: bool}>
     */
    private function childRail(SolutionFilters $filters, ?Category $category): array
    {
        if ($category === null) {
            return [];
        }

        $parentId = (int) ($category->parent_id ?? $category->getKey());
        $parent = Arr::first($this->options->rail(), fn (array $item): bool => $item['id'] === $parentId);

        return array_map(
            fn (array $item): array => $this->railLink($item, $filters, $item['id'] === $category->getKey()),
            $parent['children'] ?? [],
        );
    }

    /**
     * @param  array{id: int, slug: string, name: string}  $item
     * @return array{slug: string, name: string, url: string, current: bool}
     */
    private function railLink(array $item, SolutionFilters $filters, bool $current): array
    {
        return [
            'slug' => $item['slug'],
            'name' => $item['name'],
            'url' => $filters->withPage(1)->url(route('solutions.category', ['category' => $item['slug']]), null),
            'current' => $current,
        ];
    }

    private function emptyState(SolutionFilters $filters, ?Category $category): string
    {
        return match (true) {
            $filters->activeCount() > 0 => 'filters',
            $category !== null => 'category',
            default => 'catalog',
        };
    }

    private function baseUrl(?Category $category): string
    {
        return $category === null
            ? route('solutions.index')
            : route('solutions.category', ['category' => $category->slug]);
    }
}
