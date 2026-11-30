<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Models\Vendor;
use App\Services\LeadRateLimiter;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Technical SEO of the layout: canonical, hreflang, Open Graph and robots meta on public pages.
 */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    /** Paths of every public page, after the locale prefix. */
    private const PUBLIC_PATHS = [
        '', '/solutions', '/solutions/pos', '/products/demo', '/vendors', '/vendors/acme',
        '/compare', '/services', '/auto-id', '/startup', '/contact',
    ];

    /** @var array<string, string> locale => og:locale */
    private const OG_LOCALES = ['uz' => 'uz_UZ', 'ru' => 'ru_RU', 'en' => 'en_US'];

    private function catalog(): Product
    {
        return Product::factory()->create([
            'slug' => 'demo',
            'vendor_id' => Vendor::factory()->create(['slug' => 'acme']),
            'category_id' => Category::factory()->create(['slug' => 'pos']),
        ]);
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();

        return new DOMXPath($document);
    }

    /**
     * Values of one attribute across the elements an XPath finds.
     *
     * @return list<string>
     */
    private function values(string $html, string $query, string $attribute): array
    {
        $values = [];

        foreach ($this->xpath($html)->query($query) as $node) {
            $values[] = $node->getAttribute($attribute);
        }

        return $values;
    }

    private function canonical(string $html): ?string
    {
        return $this->values($html, '//head/link[@rel="canonical"]', 'href')[0] ?? null;
    }

    private function og(string $html, string $property): ?string
    {
        return $this->values($html, '//head/meta[@property="'.$property.'"]', 'content')[0] ?? null;
    }

    private function metaName(string $html, string $name): ?string
    {
        return $this->values($html, '//head/meta[@name="'.$name.'"]', 'content')[0] ?? null;
    }

    /**
     * @return array<string, string> hreflang => href
     */
    private function hreflangs(string $html): array
    {
        $links = [];

        foreach ($this->xpath($html)->query('//head/link[@rel="alternate"]') as $node) {
            $links[$node->getAttribute('hreflang')] = $node->getAttribute('href');
        }

        return $links;
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function locales(): array
    {
        return ['uz' => ['uz'], 'ru' => ['ru'], 'en' => ['en']];
    }

    #[DataProvider('locales')]
    public function test_every_public_page_has_canonical_alternates_and_open_graph(string $locale): void
    {
        $this->catalog();

        foreach (self::PUBLIC_PATHS as $path) {
            $html = $this->get("/{$locale}{$path}")->assertOk()->getContent();
            $expected = url("/{$locale}{$path}");

            $this->assertSame($expected, $this->canonical($html), $path);
            $this->assertSame([
                'uz' => url("/uz{$path}"),
                'ru' => url("/ru{$path}"),
                'en' => url("/en{$path}"),
                'x-default' => url("/uz{$path}"),
            ], $this->hreflangs($html), $path);

            $this->assertStringContainsString('RSG SOFT', (string) $this->og($html, 'og:title'), $path);
            $this->assertNotEmpty($this->og($html, 'og:description'), $path);
            $this->assertSame($expected, $this->og($html, 'og:url'), $path);
            $this->assertSame('website', $this->og($html, 'og:type'), $path);
            $this->assertSame('RSG SOFT', $this->og($html, 'og:site_name'), $path);
            $this->assertSame(self::OG_LOCALES[$locale], $this->og($html, 'og:locale'), $path);
            $this->assertEqualsCanonicalizing(
                array_values(array_diff(self::OG_LOCALES, [self::OG_LOCALES[$locale]])),
                $this->values($html, '//head/meta[@property="og:locale:alternate"]', 'content'),
                $path,
            );
            $this->assertStringStartsWith('http', (string) $this->og($html, 'og:image'), $path);
            $this->assertNotNull($this->metaName($html, 'twitter:card'), $path);
            $this->assertNotEmpty($this->metaName($html, 'description'), $path);
            $this->assertMatchesRegularExpression('~<html lang="'.$locale.'">~', $html, $path);
        }
    }

    public function test_default_canonical_drops_the_query_string(): void
    {
        foreach (['/en/services?utm_source=ads', '/en/contact?source=header&product=x'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $clean = url(strtok($url, '?'));

            $this->assertSame($clean, $this->canonical($html));
            $this->assertSame($clean, $this->og($html, 'og:url'));
        }
    }

    public function test_a_page_keeps_its_own_canonical(): void
    {
        $this->catalog();
        Product::factory()->count(12)->create(['vendor_id' => Vendor::query()->first()]);

        $html = $this->get('/en/vendors/acme?page=2&utm_source=ads')->assertOk()->getContent();

        $this->assertSame(url('/en/vendors/acme').'?page=2', $this->canonical($html));
        $this->assertSame(url('/en/vendors/acme').'?page=2', $this->og($html, 'og:url'));
    }

    public function test_noindex_pages_stay_noindex_with_alternates(): void
    {
        $this->catalog();

        foreach (['/en/compare', '/en/solutions?size=small'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertSame('noindex,follow', $this->metaName($html, 'robots'));
            $this->assertSame(url(strtok($url, '?')), $this->canonical($html));
            $this->assertCount(4, $this->hreflangs($html));
        }
    }

    public function test_lead_limit_page_is_noindex_and_claims_no_canonical(): void
    {
        $this->mock(LeadRateLimiter::class, function ($mock): void {
            $mock->shouldReceive('isExhausted')->andReturn(true);
            $mock->shouldReceive('secondsLeft')->andReturn(60);
        });

        $html = $this->post('/en/leads')->assertStatus(429)->getContent();

        $this->assertSame('noindex', $this->metaName($html, 'robots'));
        $this->assertNull($this->canonical($html));
        $this->assertNull($this->og($html, 'og:url'));
    }

    public function test_admin_pages_are_noindex(): void
    {
        $login = $this->get('/admin/login')->assertOk()->getContent();
        $this->assertSame('noindex, nofollow', $this->metaName($login, 'robots'));

        $this->actingAs(User::factory()->admin()->create());
        $dashboard = $this->get('/admin')->assertOk()->getContent();
        $this->assertSame('noindex, nofollow', $this->metaName($dashboard, 'robots'));
    }

    public function test_missing_pages_print_no_canonical_or_open_graph(): void
    {
        Category::factory()->inactive()->create(['slug' => 'hidden']);

        foreach (['/en/products/missing', '/en/vendors/missing', '/en/solutions/missing', '/en/solutions/hidden'] as $url) {
            $response = $this->get($url)->assertNotFound();

            $response->assertDontSee('rel="canonical"', false);
            $response->assertDontSee('og:url', false);
        }
    }

    public function test_product_page_uses_its_main_image_with_an_absolute_url(): void
    {
        Storage::fake('public');
        $product = $this->catalog();
        ProductImage::factory()->create(['product_id' => $product, 'path' => 'products/second.jpg', 'sort_order' => 2]);
        ProductImage::factory()->create(['product_id' => $product, 'path' => 'products/main.jpg', 'sort_order' => 1]);

        $html = $this->get('/en/products/demo')->assertOk()->getContent();

        $this->assertSame(url('/storage/products/main.jpg'), $this->og($html, 'og:image'));
        $this->assertSame('summary_large_image', $this->metaName($html, 'twitter:card'));
    }

    public function test_pages_without_an_image_use_the_logo(): void
    {
        $this->catalog();

        foreach (['/en/services', '/en/products/demo'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertSame(asset('images/rsg-logo.jpg'), $this->og($html, 'og:image'));
            $this->assertSame('summary', $this->metaName($html, 'twitter:card'));
        }

        $this->assertFileExists(public_path('images/rsg-logo.jpg'));
    }

    public function test_description_is_never_empty(): void
    {
        $category = Category::factory()->create(['slug' => 'bare', 'description' => null]);
        Product::factory()->create([
            'slug' => 'bare-product',
            'category_id' => $category,
            'tagline' => null,
            'description' => null,
            'meta_description' => null,
        ]);

        $this->assertSame(
            __('catalog.list.lead', [], 'en'),
            $this->metaName($this->get('/en/solutions/bare')->assertOk()->getContent(), 'description'),
        );
        $this->assertSame(
            __('home.meta.description', [], 'en'),
            $this->metaName($this->get('/en/products/bare-product')->assertOk()->getContent(), 'description'),
        );
    }

    public function test_product_name_stays_escaped_in_meta_tags(): void
    {
        $name = '"><script>alert(1)</script>';
        Product::factory()->create(['slug' => 'xss', 'name' => $name, 'tagline' => ['en' => $name]]);

        $html = $this->get('/en/products/xss')->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertSame($name.' | RSG SOFT', $this->og($html, 'og:title'));
        $this->assertSame($name, $this->og($html, 'og:description'));
        $this->assertSame($name, $this->metaName($html, 'description'));
    }

    public function test_main_fonts_are_preloaded_in_the_subset_of_the_locale(): void
    {
        $expected = ['uz' => 'latin', 'en' => 'latin', 'ru' => 'cyrillic'];

        foreach ($expected as $locale => $subset) {
            $html = $this->get("/{$locale}/contact")->assertOk()->getContent();

            $this->assertSame(4, preg_match_all('/<link rel="preload" href="[^"]+\.woff2" as="font" type="font\/woff2" crossorigin>/', $html), $locale);
            $this->assertStringContainsString("ibm-plex-sans-{$subset}-400-normal", $html, $locale);
        }
    }
}
