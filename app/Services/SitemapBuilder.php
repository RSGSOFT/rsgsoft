<?php

namespace App\Services;

use App\Enums\Locale;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use App\Support\LocaleUrls;
use Carbon\CarbonInterface;
use DOMDocument;
use DOMElement;
use Illuminate\Database\Eloquent\Builder;

/**
 * The XML sitemap: one <url> per page and locale, each listing every language version (uz, ru, en, x-default).
 *
 * The cache holds route names, slugs and dates, never absolute URLs: those depend on the host of the request, so a
 * forged Host header must not end up in an entry other visitors read. URLs come from the same LocaleUrls::forNamedRoute()
 * the layout prints, so a sitemap entry is always the page's own canonical.
 */
class SitemapBuilder
{
    private const SITEMAP_NAMESPACE = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    private const XHTML_NAMESPACE = 'http://www.w3.org/1999/xhtml';

    private const XMLNS_NAMESPACE = 'http://www.w3.org/2000/xmlns/';

    /**
     * Indexable pages that don't depend on catalog data. The compare page, /go/ links and filtered lists are noindex
     * or not pages at all, so they never belong here.
     */
    private const STATIC_ROUTES = ['home', 'solutions.index', 'vendors.index', 'services', 'auto-id', 'startup', 'contact'];

    public function __construct(private CatalogCache $catalogCache, private SiteContacts $siteContacts) {}

    public function xml(): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->formatOutput = true;

        $urlset = $document->createElementNS(self::SITEMAP_NAMESPACE, 'urlset');
        $urlset->setAttributeNS(self::XMLNS_NAMESPACE, 'xmlns:xhtml', self::XHTML_NAMESPACE);
        $document->appendChild($urlset);

        foreach ($this->pages() as $page) {
            $alternates = LocaleUrls::forNamedRoute($page['route'], $page['params']);

            foreach ($alternates as $url) {
                $this->appendUrl($urlset, $url, $page['lastmod'], $alternates);
            }
        }

        return (string) $document->saveXML();
    }

    /**
     * Every indexable page as plain data. The TTL is the one of the catalog lists, so a scheduled product reaches the
     * sitemap as soon as it reaches them. Vendors and categories are read from the same product query instead of the
     * cached vendor counts: two nested caches could delay a scheduled product by twice the TTL.
     *
     * The privacy policy is added outside that cache: it depends on the site settings, whose cache is cleared on save.
     *
     * @return list<array{route: string, params: array<string, string>, lastmod: ?string}>
     */
    public function pages(): array
    {
        return [...$this->catalogPages(), ...$this->privacyPage()];
    }

    /**
     * @return list<array{route: string, params: array<string, string>, lastmod: ?string}>
     */
    private function privacyPage(): array
    {
        if (! $this->siteContacts->hasPrivacyPolicy()) {
            return [];
        }

        // A W3C date (Y-m-d) is a valid <lastmod>.
        return [['route' => 'privacy', 'params' => [], 'lastmod' => $this->siteContacts->privacyUpdatedAt()]];
    }

    /**
     * @return list<array{route: string, params: array<string, string>, lastmod: ?string}>
     */
    private function catalogPages(): array
    {
        return $this->catalogCache->remember('sitemap:pages', SolutionSearch::CACHE_TTL, function (): array {
            $products = Product::query()->published()->ordered()
                ->get(['id', 'slug', 'vendor_id', 'category_id', 'updated_at', 'published_at']);

            $static = array_map(
                fn (string $route): array => ['route' => $route, 'params' => [], 'lastmod' => null],
                self::STATIC_ROUTES,
            );

            return [
                ...$static,
                ...$this->categoryPages($products->pluck('category_id')->unique()->values()->all()),
                ...$products->map(fn (Product $product): array => [
                    'route' => 'products.show',
                    'params' => ['slug' => $product->slug],
                    'lastmod' => $this->lastmod($product->updated_at, $product->published_at),
                ])->all(),
                ...$this->vendorPages($products->pluck('vendor_id')->unique()->values()->all()),
            ];
        });
    }

    /**
     * Categories with a published product, and the parents of those: a parent page lists its sub-categories' products.
     * published() already requires an active category and an active parent, so all of these have a public page.
     *
     * @param  list<int>  $categoryIds
     * @return list<array{route: string, params: array<string, string>, lastmod: ?string}>
     */
    private function categoryPages(array $categoryIds): array
    {
        return Category::query()
            ->active()
            ->where(function (Builder $query) use ($categoryIds): void {
                $query->whereKey($categoryIds)
                    ->orWhereHas('children', fn (Builder $query) => $query->whereKey($categoryIds));
            })
            ->ordered()
            ->get(['id', 'slug', 'updated_at'])
            ->map(fn (Category $category): array => [
                'route' => 'solutions.category',
                'params' => ['category' => $category->slug],
                'lastmod' => $this->lastmod($category->updated_at),
            ])
            ->all();
    }

    /**
     * Active vendors with a published product: the rule of VendorDirectory, which makes any other vendor page noindex.
     *
     * @param  list<int>  $vendorIds
     * @return list<array{route: string, params: array<string, string>, lastmod: ?string}>
     */
    private function vendorPages(array $vendorIds): array
    {
        return Vendor::query()
            ->active()
            ->whereKey($vendorIds)
            ->ordered()
            ->get(['id', 'slug', 'updated_at'])
            ->map(fn (Vendor $vendor): array => [
                'route' => 'vendors.show',
                'params' => ['slug' => $vendor->slug],
                'lastmod' => $this->lastmod($vendor->updated_at),
            ])
            ->all();
    }

    /**
     * The latest known date: a scheduled product changes for crawlers when it is published, not when it was last saved.
     */
    private function lastmod(?CarbonInterface ...$dates): ?string
    {
        $known = array_filter($dates);

        return $known === [] ? null : max($known)->toAtomString();
    }

    /**
     * Each element joins the tree before it gets children: DOM then reuses the root's namespaces instead of repeating
     * them on every link.
     *
     * @param  array<string, string>  $alternates  URL per locale code
     */
    private function appendUrl(DOMElement $urlset, string $url, ?string $lastmod, array $alternates): void
    {
        $document = $urlset->ownerDocument;
        $element = $urlset->appendChild($document->createElementNS(self::SITEMAP_NAMESPACE, 'url'));

        $this->appendText($element, 'loc', $url);

        if ($lastmod !== null) {
            $this->appendText($element, 'lastmod', $lastmod);
        }

        $links = [...$alternates, 'x-default' => $alternates[Locale::default()->value]];

        foreach ($links as $hreflang => $href) {
            $link = $element->appendChild($document->createElementNS(self::XHTML_NAMESPACE, 'xhtml:link'));
            $link->setAttribute('rel', 'alternate');
            $link->setAttribute('hreflang', $hreflang);
            $link->setAttribute('href', $href);
        }
    }

    private function appendText(DOMElement $parent, string $name, string $value): void
    {
        $element = $parent->appendChild($parent->ownerDocument->createElementNS(self::SITEMAP_NAMESPACE, $name));
        $element->textContent = $value;
    }
}
