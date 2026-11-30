<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\CatalogCache;
use App\Services\SitemapBuilder;
use App\Services\SolutionSearch;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    private function xpath(): DOMXPath
    {
        $this->app->make(CatalogCache::class)->invalidate();

        return $this->parse($this->get('/sitemap.xml')->assertOk()->getContent());
    }

    private function parse(string $xml): DOMXPath
    {
        $document = new DOMDocument;
        $this->assertTrue($document->loadXML($xml), 'The sitemap is not well-formed XML.');

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $xpath->registerNamespace('x', 'http://www.w3.org/1999/xhtml');

        return $xpath;
    }

    /**
     * @return list<string>
     */
    private function locs(?DOMXPath $xpath = null): array
    {
        $locs = [];

        foreach (($xpath ?? $this->xpath())->query('//s:url/s:loc') as $node) {
            $locs[] = $node->textContent;
        }

        return $locs;
    }

    private function product(string $slug, array $attributes = []): Product
    {
        return Product::factory()->create(['slug' => $slug, ...$attributes]);
    }

    public function test_it_is_valid_xml_with_the_xml_content_type(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();

        $this->assertSame('application/xml', $response->headers->get('Content-Type'));
        $this->assertSame('urlset', $this->parse($response->getContent())->document->documentElement->localName);
    }

    public function test_it_lists_static_pages_in_every_locale(): void
    {
        $locs = $this->locs();

        foreach (['uz', 'ru', 'en'] as $locale) {
            foreach (['', '/services', '/auto-id', '/startup', '/contact', '/solutions', '/vendors'] as $path) {
                $this->assertContains(url("/{$locale}{$path}"), $locs);
            }
        }
    }

    public function test_it_lists_published_catalog_pages(): void
    {
        $vendor = Vendor::factory()->create(['slug' => 'acme']);
        $category = Category::factory()->create(['slug' => 'pos']);
        $this->product('active-one', ['vendor_id' => $vendor, 'category_id' => $category]);
        $this->product('no-date', ['vendor_id' => $vendor, 'category_id' => $category, 'published_at' => null]);

        $locs = $this->locs();

        foreach (['uz', 'ru', 'en'] as $locale) {
            foreach (['/products/active-one', '/products/no-date', '/solutions/pos', '/vendors/acme'] as $path) {
                $this->assertContains(url("/{$locale}{$path}"), $locs);
            }
        }
    }

    public function test_coming_soon_products_are_listed_because_their_page_is_indexable(): void
    {
        Product::factory()->comingSoon()->create(['slug' => 'soon']);

        $this->assertContains(url('/en/products/soon'), $this->locs());
        $this->get('/en/products/soon')->assertOk()->assertDontSee('name="robots"', false);
    }

    public function test_unpublished_products_are_absent(): void
    {
        Product::factory()->draft()->create(['slug' => 'a-draft']);
        Product::factory()->archived()->create(['slug' => 'an-archived']);
        Product::factory()->scheduled()->create(['slug' => 'a-future']);
        $this->product('a-deleted')->delete();
        $this->product('a-hidden-vendor', ['vendor_id' => Vendor::factory()->inactive()]);
        $this->product('a-hidden-category', ['category_id' => Category::factory()->inactive()]);
        $this->product('a-hidden-parent', [
            'category_id' => Category::factory()->childOf(Category::factory()->inactive()->create()),
        ]);

        $xml = implode("\n", $this->locs());

        $this->assertStringNotContainsString('/products/', $xml);
    }

    public function test_inactive_or_empty_vendors_and_categories_are_absent(): void
    {
        $inactiveVendor = Vendor::factory()->inactive()->create(['slug' => 'off-vendor']);
        $inactiveCategory = Category::factory()->inactive()->create(['slug' => 'off-category']);
        $this->product('p1', ['vendor_id' => $inactiveVendor]);
        $this->product('p2', ['category_id' => $inactiveCategory]);

        // Only a draft: the vendor page is noindex and the category has nothing to show.
        Product::factory()->draft()->create([
            'vendor_id' => Vendor::factory()->create(['slug' => 'draft-vendor']),
            'category_id' => Category::factory()->create(['slug' => 'draft-category']),
        ]);
        Vendor::factory()->create(['slug' => 'empty-vendor']);
        Category::factory()->create(['slug' => 'empty-category']);

        $locs = $this->locs();

        foreach (['/vendors/off-vendor', '/vendors/draft-vendor', '/vendors/empty-vendor'] as $path) {
            $this->assertNotContains(url('/en'.$path), $locs);
        }
        foreach (['/solutions/off-category', '/solutions/draft-category', '/solutions/empty-category'] as $path) {
            $this->assertNotContains(url('/en'.$path), $locs);
        }
    }

    public function test_a_parent_category_is_listed_when_only_its_child_has_products(): void
    {
        $parent = Category::factory()->create(['slug' => 'parent']);
        $child = Category::factory()->childOf($parent)->create(['slug' => 'child']);
        $this->product('nested', ['category_id' => $child]);

        $locs = $this->locs();

        $this->assertContains(url('/en/solutions/parent'), $locs);
        $this->assertContains(url('/en/solutions/child'), $locs);
    }

    public function test_it_never_lists_compare_go_admin_or_query_urls(): void
    {
        $this->product('demo');

        foreach ($this->locs() as $loc) {
            $this->assertDoesNotMatchRegularExpression('~/(compare|go|admin|ui)(/|$)|\?~', $loc);
        }
    }

    public function test_every_url_lists_all_its_language_versions(): void
    {
        $this->product('demo');
        $xpath = $this->xpath();
        $urls = $xpath->query('//s:url');

        $this->assertGreaterThan(0, $urls->length);

        foreach ($urls as $url) {
            /** @var DOMElement $url */
            $loc = $xpath->evaluate('string(s:loc)', $url);
            $path = preg_replace('~^.*/(uz|ru|en)(?=/|$)~', '', $loc);
            $links = [];

            foreach ($xpath->query('x:link', $url) as $link) {
                /** @var DOMElement $link */
                $this->assertSame('alternate', $link->getAttribute('rel'));
                $links[$link->getAttribute('hreflang')] = $link->getAttribute('href');
            }

            $this->assertSame([
                'uz' => url("/uz{$path}"),
                'ru' => url("/ru{$path}"),
                'en' => url("/en{$path}"),
                'x-default' => url("/uz{$path}"),
            ], $links);
            $this->assertContains($loc, $links);
        }
    }

    public function test_lastmod_is_the_latest_known_date_and_static_pages_have_none(): void
    {
        $this->travelTo('2026-06-01 10:00:00');
        $product = $this->product('demo', ['published_at' => '2026-05-01 10:00:00']);
        $this->travelTo('2026-07-01 10:00:00');
        DB::table('products')->where('id', $product->id)->update(['published_at' => '2026-06-15 10:00:00']);

        $xpath = $this->xpath();
        $lastmod = fn (string $path): string => $xpath->evaluate('string(//s:url[s:loc="'.url($path).'"]/s:lastmod)');

        $this->assertStringStartsWith('2026-06-15T10:00:00', $lastmod('/en/products/demo'));
        $this->assertStringStartsWith('2026-06-01T10:00:00', $lastmod('/en/vendors/'.$product->vendor->slug));
        $this->assertSame('', $lastmod('/en/services'));
    }

    public function test_every_url_is_the_indexable_canonical_of_its_page(): void
    {
        $vendor = Vendor::factory()->create(['slug' => 'acme']);
        $parent = Category::factory()->create(['slug' => 'parent']);
        $child = Category::factory()->childOf($parent)->create(['slug' => 'child']);
        $this->product('demo', ['vendor_id' => $vendor, 'category_id' => $child]);
        Product::factory()->comingSoon()->create(['slug' => 'soon', 'vendor_id' => $vendor]);

        foreach ($this->locs() as $loc) {
            $this->get($loc)
                ->assertOk()
                ->assertSee('<link rel="canonical" href="'.$loc.'">', false)
                ->assertDontSee('name="robots"', false);
        }
    }

    public function test_cached_entries_are_plain_data_without_hosts(): void
    {
        $this->product('demo');

        $pages = $this->app->make(SitemapBuilder::class)->pages();

        $this->assertSame($pages, unserialize(serialize($pages), ['allowed_classes' => false]));
        $this->assertStringNotContainsString('://', (string) json_encode($pages));
    }

    public function test_a_forged_host_does_not_reach_other_visitors(): void
    {
        $this->get('http://evil.test/sitemap.xml')->assertOk();

        // A full URL: the test client builds a relative one on the host of the previous request.
        $this->get('http://soft.test/sitemap.xml')
            ->assertOk()
            ->assertSee('http://soft.test/en/services', false)
            ->assertDontSee('evil.test');
    }

    public function test_namespaces_are_declared_only_on_the_root(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertSame(1, substr_count($xml, 'xmlns:xhtml='));
    }

    public function test_a_change_reaches_the_cached_sitemap_after_invalidate(): void
    {
        $product = $this->product('demo');
        $this->assertContains(url('/en/products/demo'), $this->locs());

        $product->update(['status' => ProductStatus::Draft]);
        $cached = $this->get('/sitemap.xml')->getContent();
        $this->assertStringContainsString('/en/products/demo', $cached);

        $this->assertNotContains(url('/en/products/demo'), $this->locs());
    }

    public function test_a_product_past_its_publish_date_vanishes_when_rescheduled_and_invalidated(): void
    {
        $product = $this->product('demo');
        $this->assertContains(url('/en/products/demo'), $this->locs());

        $product->update(['published_at' => now()->addDay()]);

        $this->assertNotContains(url('/en/products/demo'), $this->locs());
    }

    public function test_a_scheduled_product_appears_within_the_catalog_ttl_without_invalidate(): void
    {
        Product::factory()->create(['slug' => 'scheduled', 'published_at' => now()->addSeconds(60)]);

        $this->assertStringNotContainsString('scheduled', $this->get('/sitemap.xml')->getContent());

        $this->travel(SolutionSearch::CACHE_TTL + 1)->seconds();

        $this->assertStringContainsString('/en/products/scheduled', $this->get('/sitemap.xml')->getContent());
    }

    public function test_robots_file_rules(): void
    {
        $lines = file(public_path('robots.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ([
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /*/go/',
            'Disallow: /livewire',
            'Disallow: /*/search',
            'Sitemap: https://soft.rsg.uz/sitemap.xml',
        ] as $line) {
            $this->assertContains($line, $lines);
        }

        // Crawlers must be able to fetch these pages to see their noindex.
        $this->assertStringNotContainsString('compare', implode("\n", $lines));
        $this->assertStringNotContainsString('?', implode("\n", $lines));
    }
}
