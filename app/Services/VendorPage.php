<?php

namespace App\Services;

use App\Enums\PartnerLevel;
use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\HtmlString;

/**
 * Everything the vendor page shows (catalog spec §6.4), built by VendorDirectory::page(). Like ProductPage it holds
 * public data only; the products are forCard() models for x-product-card.
 */
final readonly class VendorPage
{
    /**
     * @param  list<array{url: ?string, label: string}>  $breadcrumbs  for x-breadcrumbs; the last one is the vendor
     * @param  ?array{level: PartnerLevel, label: string}  $badge  for x-partner-badge; null for referral
     * @param  ?string  $sentence  spec §6.1; null for referral
     * @param  ?HtmlString  $description  safe HTML for a `.rich` block, its headings start at h2
     * @param  ?string  $descriptionLocale  set when the text is in another locale, for a lang attribute
     * @param  string  $productsCount  for example "3 solutions"
     * @param  LengthAwarePaginator<int, Product>  $products  12 per page; links end in #results
     * @param  bool  $isEmpty  no published products: show the empty state instead of the grid
     * @param  array{title: string, description: string, canonical: string, robots: ?string}  $seo
     */
    public function __construct(
        public string $name,
        public string $slug,
        public array $breadcrumbs,
        public ?string $logoUrl,
        public ?array $badge,
        public ?string $sentence,
        public ?string $country,
        public ?string $market,
        public ?HtmlString $description,
        public ?string $descriptionLocale,
        public ?string $websiteUrl,
        public string $leadUrl,
        public string $productsTitle,
        public string $productsCount,
        public LengthAwarePaginator $products,
        public bool $isEmpty,
        public string $solutionsUrl,
        public array $seo,
        public string $lastPageUrl,
    ) {}

    public function isPastTheEnd(): bool
    {
        return $this->products->currentPage() > $this->products->lastPage();
    }
}
