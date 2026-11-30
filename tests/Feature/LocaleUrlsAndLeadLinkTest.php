<?php

namespace Tests\Feature;

use App\Enums\LeadType;
use App\Enums\Locale;
use App\Models\Category;
use App\Models\Edition;
use App\Models\Product;
use App\Models\Vendor;
use App\Support\LeadLink;
use App\Support\LocaleUrls;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class LocaleUrlsAndLeadLinkTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<string>
     */
    private function hreflangs(string $content): array
    {
        preg_match_all('~<link rel="alternate" hreflang="[^"]+" href="([^"]+)"~', $content, $matches);

        return $matches[1];
    }

    public function test_hreflang_stays_clean_on_filtered_pages(): void
    {
        Product::factory()->count(13)->create(['deployment' => ['cloud']]);

        $content = $this->get('/en/solutions?deployment=cloud&sort=name&page=2&utm_source=x')->assertOk()->getContent();

        $this->assertSame(
            [url('/uz/solutions'), url('/ru/solutions'), url('/en/solutions'), url('/'.Locale::default()->value.'/solutions')],
            $this->hreflangs($content),
        );
    }

    public function test_hreflang_keeps_the_category_slug(): void
    {
        Category::factory()->create(['slug' => 'pos']);

        $content = $this->get('/ru/solutions/pos?deployment=cloud')->assertOk()->getContent();

        $this->assertContains(url('/en/solutions/pos'), $this->hreflangs($content));
    }

    public function test_switcher_keeps_whitelisted_params_and_drops_the_rest(): void
    {
        $this->get('/en/solutions?deployment[]=cloud&sort=name&utm_source=ad&gclid=1');

        $urls = LocaleUrls::forLanguageSwitcher();

        parse_str((string) parse_url($urls['ru'], PHP_URL_QUERY), $query);

        $this->assertStringStartsWith(url('/ru/solutions').'?', $urls['ru']);
        $this->assertSame(['deployment' => ['cloud'], 'sort' => 'name'], $query);
        $this->assertSame(array_keys(LocaleUrls::forCurrentRoute()), array_keys($urls));
    }

    public function test_switcher_keeps_every_filter_key(): void
    {
        $query = 'size=a&deployment=b&platform=c&vendor=d&industry=e&market=f&priced=1&sort=g&page=2';

        $this->get('/en/solutions?'.$query);

        parse_str((string) parse_url(LocaleUrls::forLanguageSwitcher()['uz'], PHP_URL_QUERY), $kept);
        parse_str($query, $expected);

        $this->assertEquals($expected, $kept);
    }

    public function test_switcher_keeps_lead_context_on_contact(): void
    {
        $response = $this->get('/en/contact?type=price&source=card_price&product=pos-lite&edition=start&vendor=abc&utm_campaign=x');

        $urls = LocaleUrls::forLanguageSwitcher();

        parse_str((string) parse_url($urls['uz'], PHP_URL_QUERY), $query);

        $this->assertEquals(
            ['vendor' => 'abc', 'type' => 'price', 'source' => 'card_price', 'product' => 'pos-lite', 'edition' => 'start'],
            $query,
        );
        $response->assertSee('href="'.e($urls['uz']).'"', false);
    }

    public function test_switcher_keeps_the_compare_list(): void
    {
        $this->get('/en/compare?p=a,b');

        $this->assertStringContainsString('/ru/compare?p=a%2Cb', LocaleUrls::forLanguageSwitcher()['ru']);
    }

    public function test_switcher_equals_clean_urls_without_query(): void
    {
        $this->get('/en/solutions');

        $this->assertSame(LocaleUrls::forCurrentRoute(), LocaleUrls::forLanguageSwitcher());
    }

    public function test_switcher_markup_uses_the_filtered_urls(): void
    {
        $this->get('/en/solutions?sort=name')
            ->assertSee('href="'.url('/ru/solutions').'?sort=name"', false);
    }

    public function test_lead_link_builds_the_contact_url(): void
    {
        URL::defaults(['locale' => 'ru']);

        $this->assertSame(url('/ru/contact').'?type=consultation&source=catalog_empty', LeadLink::to(LeadType::Consultation, 'catalog_empty'));
        $this->assertSame(url('/ru/contact').'?type=demo&source=product_hero&product=pos', LeadLink::to(LeadType::Demo, 'product_hero', 'pos'));
    }

    public function test_lead_link_accepts_models_and_leaves_empty_keys_out(): void
    {
        URL::defaults(['locale' => 'en']);

        $product = Product::factory()->create(['slug' => 'pos']);
        $edition = Edition::factory()->for($product)->create(['slug' => 'start']);
        $vendor = Vendor::factory()->create(['slug' => 'acme']);

        $this->assertSame(
            url('/en/contact').'?type=price&source=product_plan&product=pos&edition=start',
            LeadLink::to(LeadType::Price, 'product_plan', $product, $edition),
        );
        $this->assertSame(
            url('/en/contact').'?type=consultation&source=vendor_page&vendor=acme',
            LeadLink::to(LeadType::Consultation, 'vendor_page', vendor: $vendor),
        );
        $this->assertSame(
            url('/en/contact').'?type=price&source=x',
            LeadLink::to(LeadType::Price, 'x', ''),
        );
    }
}
