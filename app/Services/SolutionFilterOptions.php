<?php

namespace App\Services;

use App\Enums\BusinessSize;
use App\Enums\Deployment;
use App\Enums\Market;
use App\Enums\Platform;
use App\Enums\ProductPriceDisplay;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Filter options and category rails of the solutions list, cached as plain arrays through CatalogCache.
 * Labels are translated, so the locale is part of every key.
 *
 * Options list only values with at least one published product in the current context (category).
 * A group with fewer than 2 options filters nothing, so it is left out here and views just render what they get.
 */
class SolutionFilterOptions
{
    public const CACHE_TTL = 600;

    private const MIN_OPTIONS = 2;

    private const OPEN_GROUPS = 2;

    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * Slugs the URL may use, with their labels. Wider than the options: a value with no product in
     * this category is still a real filter, so it gives an empty result and a chip, not a silent reset.
     *
     * @return array{industry: array<string, string>, vendor: array<string, string>}
     */
    public function known(): array
    {
        return $this->catalogCache->remember('solutions:known:'.app()->getLocale(), self::CACHE_TTL, fn (): array => [
            'industry' => Industry::query()->ordered()->get()
                ->mapWithKeys(fn (Industry $industry): array => [$industry->slug => (string) $industry->name])->all(),
            'vendor' => Vendor::query()->active()->ordered()->pluck('name', 'slug')->all(),
        ]);
    }

    /**
     * The filter panel for a category (or the whole list), with the current selection applied.
     *
     * @return array{groups: list<array{key: string, options: list<array{value: string, label: string, selected: bool}>, selected_count: int, open: bool}>, priced: ?array{selected: bool}, visible: bool}
     */
    public function panel(?Category $category, SolutionFilters $filters): array
    {
        $options = $this->options($category);
        $groups = [];

        foreach (SolutionFilters::GROUPS as $key) {
            if (count($options[$key]) < self::MIN_OPTIONS) {
                continue;
            }

            $rows = array_map(
                fn (array $option): array => [...$option, 'selected' => $filters->has($key, $option['value'])],
                $options[$key],
            );
            $selectedCount = count(array_filter($rows, fn (array $row): bool => $row['selected']));

            $groups[] = [
                'key' => $key,
                'options' => $rows,
                'selected_count' => $selectedCount,
                'open' => count($groups) < self::OPEN_GROUPS || $selectedCount > 0,
            ];
        }

        $priced = $options[SolutionFilters::PRICED] ? ['selected' => $filters->priced] : null;

        return ['groups' => $groups, 'priced' => $priced, 'visible' => $groups !== [] || $priced !== null];
    }

    /**
     * Label of a selected value, for its chip.
     */
    public function label(string $group, string $value): string
    {
        return match ($group) {
            'industry', 'vendor' => $this->known()[$group][$value] ?? $value,
            'size' => BusinessSize::from($value)->label(),
            'deployment' => Deployment::from($value)->label(),
            'platform' => Platform::from($value)->label(),
            'market' => Market::from($value)->label(),
            default => $value,
        };
    }

    /**
     * Active top-level categories with at least one published product (in them or in a child),
     * each with its active children that have one, in sort order.
     *
     * @return list<array{id: int, slug: string, name: string, children: list<array{id: int, slug: string, name: string}>}>
     */
    public function rail(): array
    {
        return $this->catalogCache->remember('solutions:rail:'.app()->getLocale(), self::CACHE_TTL, function (): array {
            $withProducts = Product::query()->published()->distinct()->pluck('category_id')
                ->map(fn (mixed $id): int => (int) $id)->all();
            $categories = Category::query()->active()->ordered()->get();
            $children = $categories->whereNotNull('parent_id')->groupBy('parent_id');
            $rail = [];

            foreach ($categories->whereNull('parent_id') as $parent) {
                $items = $children->get($parent->getKey(), collect())
                    ->filter(fn (Category $child): bool => in_array($child->getKey(), $withProducts, true))
                    ->map(fn (Category $child): array => self::railItem($child))
                    ->values()
                    ->all();

                if ($items !== [] || in_array($parent->getKey(), $withProducts, true)) {
                    $rail[] = [...self::railItem($parent), 'children' => $items];
                }
            }

            return $rail;
        });
    }

    /**
     * Cached raw options of one context.
     *
     * @return array<string, mixed>
     */
    private function options(?Category $category): array
    {
        $context = $category === null ? 'all' : (string) $category->getKey();

        return $this->catalogCache->remember(
            'solutions:options:'.app()->getLocale().':'.$context,
            self::CACHE_TTL,
            fn (): array => $this->buildOptions($category),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildOptions(?Category $category): array
    {
        $inContext = function (Builder $query) use ($category): void {
            $query->published();

            if ($category !== null) {
                $query->inCategoryTree($category);
            }
        };

        // Raw rows: only the columns needed, and a stray value in a JSON column can't throw here.
        $rows = Product::query()->tap($inContext)->toBase()->get([
            'vendor_id', 'deployment', 'platforms', 'business_sizes', 'status', 'price_display', 'price_from',
        ]);

        $vendors = Vendor::query()->whereKey($rows->pluck('vendor_id')->unique()->all())->ordered()->get();
        $pricedCount = $rows->filter(fn (object $row): bool => $row->status === ProductStatus::Active->value
            && $row->price_display === ProductPriceDisplay::FromPrice->value
            && (float) $row->price_from > 0)->count();

        return [
            'industry' => Industry::query()->ordered()->whereHas('products', $inContext)->get()
                ->map(fn (Industry $industry): array => ['value' => $industry->slug, 'label' => (string) $industry->name])
                ->all(),
            'size' => $this->enumOptions(BusinessSize::cases(), $this->jsonValues($rows, 'business_sizes')),
            'deployment' => $this->enumOptions(Deployment::cases(), $this->jsonValues($rows, 'deployment')),
            'platform' => $this->enumOptions(Platform::cases(), $this->jsonValues($rows, 'platforms')),
            'vendor' => $vendors->map(fn (Vendor $vendor): array => ['value' => $vendor->slug, 'label' => $vendor->name])->all(),
            'market' => $this->enumOptions(Market::cases(), $vendors->map(fn (Vendor $vendor): string => $vendor->market->value)->all()),
            // A checkbox that keeps every product, or none, filters nothing either.
            SolutionFilters::PRICED => $pricedCount > 0 && $pricedCount < $rows->count(),
        ];
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return list<string>
     */
    private function jsonValues(Collection $rows, string $column): array
    {
        return $rows
            ->flatMap(fn (object $row): array => (array) json_decode((string) $row->{$column}, true))
            ->filter(fn (mixed $value): bool => is_string($value))
            ->values()
            ->all();
    }

    /**
     * Options in enum order.
     *
     * @param  list<BusinessSize|Deployment|Platform|Market>  $cases
     * @param  list<string>  $present
     * @return list<array{value: string, label: string}>
     */
    private function enumOptions(array $cases, array $present): array
    {
        $options = [];

        foreach ($cases as $case) {
            if (in_array($case->value, $present, true)) {
                $options[] = ['value' => $case->value, 'label' => $case->label()];
            }
        }

        return $options;
    }

    /**
     * @return array{id: int, slug: string, name: string}
     */
    private static function railItem(Category $category): array
    {
        return ['id' => (int) $category->getKey(), 'slug' => $category->slug, 'name' => (string) $category->name];
    }
}
