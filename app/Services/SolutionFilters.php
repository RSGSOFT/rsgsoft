<?php

namespace App\Services;

use App\Enums\BusinessSize;
use App\Enums\Deployment;
use App\Enums\Market;
use App\Enums\Platform;
use App\Enums\SolutionSort;
use Illuminate\Support\Arr;

/**
 * The normalized query string of the solutions list. Build it with fromQuery(): every param accepts a
 * scalar or an array, unknown values are dropped silently, so the rest of the code only sees valid values.
 *
 * Values inside a group keep the order of the known list, so one selection always gives one URL and one cache key.
 */
final readonly class SolutionFilters
{
    /**
     * Multi-value filter groups, in the order of the filter panel. "priced" is a separate single checkbox.
     */
    public const GROUPS = ['industry', 'size', 'deployment', 'platform', 'vendor', 'market'];

    public const PRICED = 'priced';

    private const MAX_PAGE = 100000;

    /**
     * @param  array<string, list<string>>  $selected  group => valid values; groups with nothing selected are left out
     */
    public function __construct(
        public array $selected = [],
        public bool $priced = false,
        public SolutionSort $sort = SolutionSort::Featured,
        public int $page = 1,
    ) {}

    /**
     * @param  array<array-key, mixed>  $query  raw query string
     * @param  list<string>  $industrySlugs  known industries
     * @param  list<string>  $vendorSlugs  known vendors
     */
    public static function fromQuery(array $query, array $industrySlugs, array $vendorSlugs): self
    {
        $known = [
            'industry' => $industrySlugs,
            'size' => BusinessSize::values(),
            'deployment' => Deployment::values(),
            'platform' => Platform::values(),
            'vendor' => $vendorSlugs,
            'market' => Market::values(),
        ];

        $selected = [];

        foreach ($known as $group => $values) {
            $picked = array_values(array_intersect($values, self::strings($query[$group] ?? null)));

            if ($picked !== []) {
                $selected[$group] = $picked;
            }
        }

        $page = filter_var(self::strings($query['page'] ?? null)[0] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::MAX_PAGE],
        ]);

        return new self(
            $selected,
            in_array('1', self::strings($query[self::PRICED] ?? null), true),
            SolutionSort::tryFrom(self::strings($query['sort'] ?? null)[0] ?? '') ?? SolutionSort::Featured,
            is_int($page) ? $page : 1,
        );
    }

    /**
     * @return list<string>
     */
    public function values(string $group): array
    {
        return $this->selected[$group] ?? [];
    }

    public function has(string $group, string $value): bool
    {
        return in_array($value, $this->values($group), true);
    }

    /**
     * Number of active filter values; sort and page don't count.
     */
    public function activeCount(): int
    {
        return array_sum(array_map('count', $this->selected)) + ($this->priced ? 1 : 0);
    }

    /**
     * True when the URL shows anything but the plain list: such pages are noindex with a canonical to the base URL.
     */
    public function isCustomized(): bool
    {
        return $this->activeCount() > 0 || $this->sort !== SolutionSort::Featured;
    }

    /**
     * The same selection without one value. A new selection starts on page 1.
     */
    public function without(string $group, ?string $value = null): self
    {
        if ($group === self::PRICED) {
            return new self($this->selected, false, $this->sort);
        }

        $selected = $this->selected;
        $selected[$group] = array_values(array_diff($selected[$group] ?? [], [$value]));

        if ($selected[$group] === []) {
            unset($selected[$group]);
        }

        return new self($selected, $this->priced, $this->sort);
    }

    public function withSort(SolutionSort $sort): self
    {
        return new self($this->selected, $this->priced, $sort);
    }

    public function withPage(int $page): self
    {
        return new self($this->selected, $this->priced, $this->sort, $page);
    }

    /**
     * Query params for links: defaults (sort=featured, page=1) are left out.
     *
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        return array_filter([
            ...$this->selected,
            self::PRICED => $this->priced ? 1 : null,
            'sort' => $this->sort === SolutionSort::Featured ? null : $this->sort->value,
            'page' => $this->page > 1 ? $this->page : null,
        ], fn (mixed $value): bool => $value !== null);
    }

    public function url(string $baseUrl, ?string $fragment = 'results'): string
    {
        $query = Arr::query($this->toQuery());

        return $baseUrl.($query === '' ? '' : '?'.$query).($fragment === null ? '' : '#'.$fragment);
    }

    /**
     * Identifies the result set: same hash, same ordered products on every page.
     */
    public function resultHash(): string
    {
        return sha1(json_encode([$this->selected, $this->priced, $this->sort->value], JSON_THROW_ON_ERROR));
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $value): array
    {
        return array_values(array_filter(Arr::wrap($value), fn (mixed $item): bool => is_string($item)));
    }
}
