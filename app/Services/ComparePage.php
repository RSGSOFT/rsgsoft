<?php

namespace App\Services;

use App\Enums\FeatureValue;
use App\Enums\LeadType;
use App\Models\Feature;
use App\Models\HardwareType;
use App\Models\Integration;
use App\Models\Product;
use App\Support\CompareSlugs;
use App\Support\LeadLink;
use Illuminate\Support\Collection;

/**
 * Everything the compare page shows (catalog spec §7). The view gets plain data only, so sales terms can not leak
 * from a template: no model reaches it, and a FeatureCell is reduced to its value and note.
 *
 * Unlike list data this is read live and not through CatalogCache, as on the product page: it resolves a small explicit
 * list whose visibility must be exact, models can not be cached (cache.serializable_classes is false), and cached URLs
 * would store the request host. forCompare() loads everything at once, so the query count depends on neither the
 * number of products nor the number of features.
 *
 * Only features with a value for a shown product are read. So a row where every shown product is unknown, and a group
 * left with no rows, never come up; a missing pivot among the shown ones stays unknown (null), never `no`.
 *
 * @phpstan-type PriceCell array{comingSoon: bool, price: PriceTag, priceText: ?string, leadUrl: ?string}
 * @phpstan-type FeatureRow array{name: string, cells: list<array{value: ?FeatureValue, note: ?string}>}
 * @phpstan-type Column array{name: string, slug: string, url: string, removeUrl: string, removeLabel: string, action: array{label: string, href: string, external: bool}}
 * @phpstan-type OverviewRow array{key: 'price', label: string, cells: list<PriceCell>}|array{key: string, label: string, cells: list<?string>}
 */
final readonly class ComparePage
{
    /**
     * @param  list<array{url: ?string, label: string}>  $breadcrumbs  for x-breadcrumbs; the last one is the page
     * @param  list<Column>  $columns  in URL order
     * @param  list<OverviewRow>  $overview  in spec order, cells in column order; a null text cell is unknown
     * @param  list<array{name: string, rows: list<FeatureRow>}>  $featureGroups  cells in column order; value null: unknown
     * @param  bool  $hasFeatures  false: show the muted line instead of feature groups
     * @param  list<string>  $missing  slugs dropped from the URL, for data-compare-missing; slug-shaped, nothing else known
     * @param  ?string  $missingMessage  for x-status-message; null when nothing was dropped
     * @param  ?string  $addUrl  null at the limit: hide "Add a product"
     * @param  string  $helpLeadUrl  consultation link of the help band and the empty state
     * @param  array{title: string, description: ?string, canonical: string, robots: string}  $seo
     */
    public function __construct(
        public array $breadcrumbs,
        public array $columns,
        public array $overview,
        public array $featureGroups,
        public bool $hasFeatures,
        public array $missing,
        public ?string $missingMessage,
        public int $count,
        public int $max,
        public ?string $addUrl,
        public string $clearUrl,
        public string $browseUrl,
        public string $helpLeadUrl,
        public array $seo,
    ) {}

    /**
     * @param  mixed  $list  the raw `p` query value
     */
    public static function for(mixed $list): self
    {
        $slugs = CompareSlugs::parse($list);
        $found = $slugs === []
            ? collect()
            : Product::query()->published()->forCompare()->whereIn('slug', $slugs)->get()->keyBy('slug');

        $products = collect($slugs)->map(fn (string $slug): ?Product => $found->get($slug))->filter()->values();
        $missing = array_values(array_diff($slugs, $products->pluck('slug')->all()));
        $featureGroups = self::featureGroups($products);

        return new self(
            breadcrumbs: [
                ['url' => route('home'), 'label' => __('ui.nav.home')],
                ['url' => route('solutions.index'), 'label' => __('catalog.list.title')],
                ['url' => null, 'label' => __('catalog.compare.title')],
            ],
            columns: self::columns($products),
            overview: $products->isEmpty() ? [] : self::overview($products),
            featureGroups: $featureGroups,
            hasFeatures: $featureGroups !== [],
            missing: $missing,
            missingMessage: $missing === [] ? null : trans_choice('catalog.compare.missing', count($missing)),
            count: $products->count(),
            max: CompareSlugs::MAX,
            addUrl: $products->count() < CompareSlugs::MAX ? route('solutions.index') : null,
            clearUrl: CompareSlugs::url([]),
            browseUrl: route('solutions.index'),
            helpLeadUrl: LeadLink::to(LeadType::Consultation, 'compare_help'),
            seo: [
                'title' => __('catalog.compare.title'),
                'description' => null,
                'canonical' => CompareSlugs::url([]),
                'robots' => SolutionSearch::NOINDEX,
            ],
        );
    }

    public function isEmpty(): bool
    {
        return $this->columns === [];
    }

    /**
     * A remove link leaves out the dropped slugs too, so the last one removed really ends on the bare page.
     *
     * @param  Collection<int, Product>  $products
     * @return list<Column>
     */
    private static function columns(Collection $products): array
    {
        $slugs = $products->pluck('slug')->all();

        return $products
            ->map(fn (Product $product): array => [
                'name' => $product->name,
                'slug' => $product->slug,
                'url' => route('products.show', ['slug' => $product->slug]),
                'removeUrl' => CompareSlugs::url(array_values(array_diff($slugs, [$product->slug]))),
                'removeLabel' => __('catalog.compare.remove', ['name' => $product->name]),
                'action' => ProductPageCtas::forCompare($product),
            ])
            ->all();
    }

    /**
     * Rows in the spec order (§7.4). Text cells are comma-joined; null is unknown and shows "—".
     *
     * @param  Collection<int, Product>  $products
     * @return list<OverviewRow>
     */
    private static function overview(Collection $products): array
    {
        $rows = [
            'vendor' => [__('catalog.filter.vendor'), fn (Product $product): ?string => $product->vendor->name],
            'price' => [__('catalog.product.price'), fn (Product $product): array => self::priceCell($product)],
            'deployment' => [__('catalog.filter.deployment'), fn (Product $product): ?string => self::joined($product->deployment?->map->label()->all())],
            'platforms' => [__('catalog.compare.platforms'), fn (Product $product): ?string => self::joined($product->platforms?->map->label()->all())],
            'business_size' => [__('catalog.filter.size'), fn (Product $product): ?string => self::joined($product->business_sizes?->map->label()->all())],
            'languages' => [__('catalog.compare.languages'), fn (Product $product): ?string => self::joined(array_map(strtoupper(...), array_filter((array) $product->ui_languages, 'is_string')))],
            'integrations' => [__('catalog.product.integrations'), fn (Product $product): ?string => self::joined($product->integrations->map(fn (Integration $integration): string => $integration->name)->all())],
            'hardware' => [__('catalog.product.hardware'), fn (Product $product): ?string => self::joined($product->hardwareTypes->map(fn (HardwareType $hardware): string => $hardware->name)->all())],
        ];

        return array_map(
            fn (string $key, array $row): array => ['key' => $key, 'label' => $row[0], 'cells' => $products->map($row[1])->all()],
            array_keys($rows),
            $rows,
        );
    }

    /**
     * The card's rule: the product-level price from PriceFormatter, which hides it on coming_soon. Editions are not
     * loaded at all. The fields fit x-price-line's :card, cast to an object. A hidden price on an active product links
     * to a price request; coming_soon gets its pill from `comingSoon`, with no link and no price.
     *
     * @return PriceCell
     */
    private static function priceCell(Product $product): array
    {
        $comingSoon = $product->isComingSoon();
        $price = app(PriceFormatter::class)->forProduct($product);

        return [
            'comingSoon' => $comingSoon,
            'price' => $price,
            'priceText' => $price->text(),
            'leadUrl' => $price->isHidden() && ! $comingSoon ? LeadLink::to(LeadType::Price, 'compare_column', $product) : null,
        ];
    }

    /**
     * @param  ?array<array-key, string>  $values
     */
    private static function joined(?array $values): ?string
    {
        return $values === null || $values === [] ? null : implode(', ', $values);
    }

    /**
     * Groups by their sort order, features inside by theirs, the same order as the product page.
     *
     * @param  Collection<int, Product>  $products
     * @return list<array{name: string, rows: list<FeatureRow>}>
     */
    private static function featureGroups(Collection $products): array
    {
        $features = $products
            ->flatMap(fn (Product $product): array => $product->features->all())
            ->unique(fn (Feature $feature): int => $feature->getKey())
            ->sortBy([
                fn (Feature $a, Feature $b): int => [$a->group->sort_order, $a->group->getKey()] <=> [$b->group->sort_order, $b->group->getKey()],
                fn (Feature $a, Feature $b): int => [$a->sort_order, $a->getKey()] <=> [$b->sort_order, $b->getKey()],
            ])
            ->values();

        $matrix = app(FeatureComparison::class)->matrix($products, $features);

        return $features
            ->groupBy('feature_group_id')
            ->values()
            ->map(fn (Collection $rows): array => [
                'name' => $rows->first()->group->name,
                'rows' => $rows->map(fn (Feature $feature): array => [
                    'name' => $feature->name,
                    'cells' => $products->map(function (Product $product) use ($matrix, $feature): array {
                        $cell = $matrix[$feature->getKey()][$product->getKey()];

                        return ['value' => $cell->value, 'note' => $cell->note()];
                    })->all(),
                ])->values()->all(),
            ])
            ->all();
    }
}
