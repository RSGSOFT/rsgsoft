<?php

namespace App\Services;

use App\Enums\LeadType;
use App\Enums\PartnerLevel;
use App\Models\Vendor;
use App\Support\LeadLink;
use App\Support\LocalizedText;
use App\Support\SafeMarkdown;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * The vendor list and vendor page data (catalog spec §6).
 *
 * Counts and product ids are cached as plain arrays through CatalogCache (models can't be cached). The vendors
 * themselves are read live, so a deactivated vendor disappears at once.
 */
class VendorDirectory
{
    public function __construct(
        private CatalogCache $catalogCache,
        private SolutionSearch $search,
    ) {}

    /**
     * View data of the list: active vendors with at least one published product, flat, without pagination.
     *
     * @return array{
     *     vendors: list<array{name: string, url: string, logoUrl: ?string, badge: ?array{level: PartnerLevel, label: string}, country: ?string, market: ?string, productCount: int, productCountLabel: string}>,
     *     breadcrumbs: list<array{url: ?string, label: string}>,
     *     seo: array{title: string, description: string, canonical: string, robots: ?string},
     *     emptyLeadUrl: string,
     *     helpLeadUrl: string,
     * }
     */
    public function listing(): array
    {
        $counts = $this->publishedCounts();

        $vendors = Vendor::query()->active()->whereKey(array_keys($counts))->ordered()->orderBy('id')->get();

        return [
            'vendors' => $vendors
                ->map(fn (Vendor $vendor): array => VendorCard::compact($vendor, $counts[$vendor->getKey()]))
                ->values()
                ->all(),
            'breadcrumbs' => [
                ['url' => route('home'), 'label' => __('ui.nav.home')],
                ['url' => null, 'label' => __('catalog.vendor.title')],
            ],
            'seo' => [
                'title' => __('catalog.vendor.title'),
                'description' => __('catalog.vendor.lead'),
                'canonical' => route('vendors.index'),
                'robots' => null,
            ],
            'emptyLeadUrl' => LeadLink::to(LeadType::Consultation, 'catalog_empty'),
            'helpLeadUrl' => LeadLink::to(LeadType::Consultation, 'catalog_help'),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $query  raw query string; only the page is read
     */
    public function page(Vendor $vendor, array $query): VendorPage
    {
        $url = route('vendors.show', ['slug' => $vendor->slug]);
        $products = $this->search->forVendor($vendor, $query, $url);
        $isEmpty = $products->isEmpty();
        $hero = VendorCard::summary($vendor);
        [$descriptionText, $descriptionLocale] = LocalizedText::first($vendor, 'description');
        $description = SafeMarkdown::toHtml($descriptionText, SafeMarkdown::HERO_TOP_HEADING);

        return new VendorPage(
            name: $vendor->name,
            slug: $vendor->slug,
            breadcrumbs: [
                ['url' => route('home'), 'label' => __('ui.nav.home')],
                ['url' => route('vendors.index'), 'label' => __('catalog.vendor.title')],
                ['url' => null, 'label' => $vendor->name],
            ],
            logoUrl: $hero['logoUrl'],
            badge: $hero['badge'],
            sentence: VendorCard::sentence($vendor),
            country: $hero['country'],
            market: $hero['market'],
            description: $description,
            descriptionLocale: $descriptionLocale,
            websiteUrl: VendorCard::websiteUrl($vendor),
            leadUrl: LeadLink::to(LeadType::Consultation, 'vendor_page', vendor: $vendor),
            productsTitle: __('catalog.vendor.solutions', ['vendor' => $vendor->name]),
            productsCount: VendorCard::productCountLabel($products->total()),
            products: $products,
            isEmpty: $isEmpty,
            solutionsUrl: route('solutions.index'),
            seo: $this->seo($vendor, $descriptionText, $url, $products->currentPage(), $isEmpty),
            lastPageUrl: (new SolutionFilters(page: $products->lastPage()))->url($url),
        );
    }

    /**
     * Published product count per active vendor that has any, keyed by vendor id. The count runs on the real
     * published() scope, so a draft, a future date or an inactive category is not counted.
     *
     * @return array<int, int>
     */
    private function publishedCounts(): array
    {
        return $this->catalogCache->remember('vendors:counts', SolutionSearch::CACHE_TTL, fn (): array => Vendor::query()
            ->active()
            ->withCount(['products as published_products_count' => fn (Builder $query) => $query->published()])
            ->get()
            ->filter(fn (Vendor $vendor): bool => $vendor->published_products_count > 0)
            ->mapWithKeys(fn (Vendor $vendor): array => [(int) $vendor->getKey() => (int) $vendor->published_products_count])
            ->all());
    }

    /**
     * Paginated pages stay indexable with a self-canonical, as on the solutions list. A vendor with nothing published
     * stays out of the index. Without a description the meta line is the plain heading, which claims nothing.
     *
     * @return array{title: string, description: string, canonical: string, robots: ?string}
     */
    private function seo(Vendor $vendor, ?string $descriptionText, string $url, int $page, bool $isEmpty): array
    {
        $excerpt = SafeMarkdown::toText($descriptionText);

        return [
            'title' => $vendor->name,
            'description' => $excerpt === null
                ? __('catalog.vendor.solutions', ['vendor' => $vendor->name])
                : Str::limit($excerpt, 160),
            'canonical' => (new SolutionFilters(page: $page))->url($url, null),
            'robots' => $isEmpty ? SolutionSearch::NOINDEX : null,
        ];
    }
}
