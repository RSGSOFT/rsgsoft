<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Everything the solutions list and category pages show, built by SolutionSearch::listing().
 */
final readonly class SolutionListing
{
    /**
     * @param  LengthAwarePaginator<int, Product>  $products  12 per page; links keep the filters and end in #results
     * @param  array{groups: list<array{key: string, options: list<array{value: string, label: string, selected: bool}>, selected_count: int, open: bool}>, priced: ?array{selected: bool}, visible: bool}  $filterPanel
     * @param  list<array{group: string, value: string, label: string, url: string}>  $activeFilters
     * @param  list<array{value: string, label: string, url: string, current: bool}>  $sortLinks
     * @param  ?array{all: array{url: string, current: bool}, items: list<array{slug: string, name: string, url: string, current: bool}>}  $categoryRail  null: do not render
     * @param  list<array{slug: string, name: string, url: string, current: bool}>  $childRail
     * @param  ?string  $robots  meta robots value; null for an indexable page
     * @param  'filters'|'category'|'catalog'|null  $emptyState  which empty state of spec §4.9 to show
     */
    public function __construct(
        public LengthAwarePaginator $products,
        public ?Category $category,
        public SolutionFilters $filters,
        public array $filterPanel,
        public array $activeFilters,
        public array $sortLinks,
        public ?array $categoryRail,
        public array $childRail,
        public string $baseUrl,
        public string $canonical,
        public ?string $robots,
        public ?string $emptyState,
        public string $lastPageUrl,
    ) {}

    public function isPastTheEnd(): bool
    {
        return $this->products->currentPage() > $this->products->lastPage();
    }

    /**
     * @return array<string, mixed>
     */
    public function viewData(): array
    {
        return get_object_vars($this);
    }
}
