<?php

namespace Tests\Feature;

use App\Enums\PartnerLevel;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\CatalogCache;
use DOMDocument;
use DOMNodeList;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The markup of the vendor list and vendor page (catalog spec §6, §9.3). The data rules are pinned in VendorPagesTest.
 */
class VendorPagesViewTest extends TestCase
{
    use RefreshDatabase;

    private function vendor(array $attributes = []): Vendor
    {
        return Vendor::factory()->create(['slug' => 'acme', 'name' => 'Acme', 'website_url' => 'https://acme.example', ...$attributes]);
    }

    private function product(Vendor $vendor, array $attributes = []): Product
    {
        return Product::factory()->create(['vendor_id' => $vendor->id, ...$attributes]);
    }

    private function dom(string $url): DOMXPath
    {
        $html = $this->get($url)->assertOk()->getContent();

        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8">'.$html);
        libxml_clear_errors();

        return new DOMXPath($document);
    }

    private function hasClass(string $class): string
    {
        return 'contains(concat(" ", normalize-space(@class), " "), " '.$class.' ")';
    }

    private function nodes(DOMXPath $xpath, string $query): DOMNodeList
    {
        return $xpath->query($query);
    }

    private function countNodes(DOMXPath $xpath, string $query): int
    {
        return $this->nodes($xpath, $query)->length;
    }

    /**
     * @return list<int>
     */
    private function headingLevels(DOMXPath $xpath): array
    {
        $levels = [];
        foreach ($this->nodes($xpath, '//main//*[self::h1 or self::h2 or self::h3 or self::h4]') as $node) {
            $levels[] = (int) substr($node->nodeName, 1);
        }

        return $levels;
    }

    private function assertNoSkippedLevels(array $levels): void
    {
        $previous = 0;
        foreach ($levels as $level) {
            $this->assertLessThanOrEqual($previous + 1, $level, 'Heading order skips a level: '.implode(',', $levels));
            $previous = $level;
        }
    }

    public function test_list_has_one_h1_and_no_skipped_heading_level(): void
    {
        $this->product($this->vendor());

        $xpath = $this->dom('/en/vendors');

        $this->assertSame(1, $this->countNodes($xpath, '//h1'));
        $levels = $this->headingLevels($xpath);
        $this->assertNoSkippedLevels($levels);
        $this->assertContains(3, $levels);
    }

    public function test_compact_card_with_and_without_logo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('vendors/thumbs/acme-360.webp', 'x');
        $this->product($this->vendor(['logo' => 'vendors/acme.png', 'country' => 'UZ']));
        $this->product($this->vendor(['slug' => 'plain', 'name' => 'Plain', 'logo' => null]));

        $xpath = $this->dom('/en/vendors');

        $logo = $this->nodes($xpath, '//main//img[@data-logo-img]');
        $this->assertSame(1, $logo->length, 'Only the vendor with a logo gets an image');
        $this->assertSame('Acme', $logo->item(0)->getAttribute('alt'));
        $this->assertSame('120', $logo->item(0)->getAttribute('width'));
        $this->assertSame('48', $logo->item(0)->getAttribute('height'));
        $this->assertSame(2, $this->countNodes($xpath, '//main//li//h3/a[contains(@href, "/en/vendors/")]'));
        $this->assertSame(0, $this->countNodes($xpath, '//main//li[.//h3/a[normalize-space()="Plain"]]//img'));
        $this->assertStringContainsString('1 solution', $this->nodes($xpath, '//main//li[.//h3/a[normalize-space()="Plain"]]')->item(0)->textContent);
    }

    public function test_list_never_shows_the_website_link_or_description(): void
    {
        $this->product($this->vendor(['description' => ['en' => 'Secret blurb']]));

        $this->get('/en/vendors')->assertOk()->assertDontSee('acme.example')->assertDontSee('Secret blurb');
    }

    public function test_referral_vendor_shows_no_pill_and_no_sentence(): void
    {
        $vendor = $this->vendor(['partner_level' => PartnerLevel::Referral]);
        $this->product($vendor);

        $list = $this->dom('/en/vendors');
        $this->assertSame(0, $this->countNodes($list, '//main//li//span['.$this->hasClass('rounded-full').']'));

        $page = $this->dom('/en/vendors/acme');
        $this->assertSame(0, $this->countNodes($page, '//main//span['.$this->hasClass('rounded-full').'][contains(@class, "font-mono")]'));
        $this->assertSame(0, $this->countNodes($page, '//section[1]//p['.$this->hasClass('text-muted').'][not(contains(@class, "font-mono"))]'));
    }

    public function test_certified_partner_vendor_page_shows_pill_and_sentence(): void
    {
        $this->product($this->vendor(['partner_level' => PartnerLevel::CertifiedPartner]));

        $this->get('/en/vendors/acme')->assertOk()
            ->assertSee('RSG SOFT is a certified partner of Acme.')
            ->assertSee(PartnerLevel::CertifiedPartner->label());
    }

    public function test_hero_description_headings_never_skip_a_level(): void
    {
        foreach (['# Features', '## Features'] as $index => $heading) {
            $vendor = $this->vendor(['slug' => "acme-{$index}", 'description' => ['en' => "{$heading}\n\nText"]]);
            $this->product($vendor);

            $levels = $this->headingLevels($this->dom("/en/vendors/{$vendor->slug}"));

            $this->assertSame([1, 2], array_slice($levels, 0, 2));
            $this->assertNoSkippedLevels($levels);
        }
    }

    public function test_stale_cached_ids_show_the_empty_state_not_an_empty_grid(): void
    {
        $vendor = $this->vendor();
        $product = $this->product($vendor);

        $this->get('/en/vendors/acme')->assertOk()->assertDontSee(__('catalog.vendor.none'));

        Product::query()->whereKey($product->id)->update(['status' => ProductStatus::Draft]);

        $this->get('/en/vendors/acme')->assertOk()->assertSee(__('catalog.vendor.none'));
    }

    public function test_vendor_page_has_one_h1_and_ordered_headings(): void
    {
        $this->product($this->vendor());

        $xpath = $this->dom('/en/vendors/acme');

        $this->assertSame(1, $this->countNodes($xpath, '//h1'));
        $levels = $this->headingLevels($xpath);
        $this->assertSame(1, $levels[0]);
        $this->assertNoSkippedLevels($levels);
        $this->assertSame(0, $this->countNodes($xpath, '//main//section[1]//img[@alt!=""]'), 'The hero logo is decorative next to the h1');
    }

    public function test_website_link_has_rel_target_and_sr_text(): void
    {
        $this->product($this->vendor());

        $xpath = $this->dom('/en/vendors/acme');
        $link = $this->nodes($xpath, '//main//a[@href="https://acme.example"]');

        $this->assertSame(1, $link->length);
        $this->assertSame('_blank', $link->item(0)->getAttribute('target'));
        $this->assertStringContainsString('noopener', $link->item(0)->getAttribute('rel'));
        $this->assertStringContainsString('(opens in a new tab)', $link->item(0)->textContent);
    }

    public function test_website_link_is_absent_without_a_url(): void
    {
        $this->product($this->vendor(['website_url' => null]));

        $xpath = $this->dom('/en/vendors/acme');

        $this->assertSame(0, $this->countNodes($xpath, '//main//a[@target="_blank"][not(ancestor::li)]'));
    }

    public function test_results_anchor_and_pagination_links(): void
    {
        $vendor = $this->vendor();
        Product::factory()->count(13)->create(['vendor_id' => $vendor->id]);

        $xpath = $this->dom('/en/vendors/acme');

        $this->assertSame(1, $this->countNodes($xpath, '//*[@id="results"]'));
        $this->assertGreaterThan(0, $this->countNodes($xpath, '//*[@id="results"]//li//h3'));
        $this->assertGreaterThan(0, $this->countNodes($xpath, '//nav//a[contains(@href, "page=2") and contains(@href, "#results")]'));
    }

    public function test_the_vendor_page_has_exactly_one_red_primary_in_the_content(): void
    {
        $this->product($this->vendor());

        $xpath = $this->dom('/en/vendors/acme');
        $red = '(self::a or self::button) and '.$this->hasClass('bg-red-fill');

        $this->assertSame(1, $this->countNodes($xpath, '//main//*['.$red.']'));
        $this->assertSame(0, $this->countNodes($xpath, '//header//a[contains(@href, "source=vendor_page")]['.$this->hasClass('bg-red-fill').']'), 'The header CTA is ghost here');
        $this->assertSame(0, $this->countNodes($xpath, '//main//*['.$red.'][not(ancestor::*[@data-hide-mobile-cta])]'));
    }

    public function test_the_empty_vendor_page_keeps_one_red_primary_and_a_ghost_phone_bar(): void
    {
        $this->product($this->vendor(), ['status' => ProductStatus::Draft]);

        $xpath = $this->dom('/en/vendors/acme');
        $red = '(self::a or self::button) and '.$this->hasClass('bg-red-fill');

        $this->assertSame(1, $this->countNodes($xpath, '//h1'));
        $this->assertSame(1, $this->countNodes($xpath, '//*[@id="results"]//h2[normalize-space()="No solutions published yet"]'));
        $this->assertSame(1, $this->countNodes($xpath, '//*['.$red.'][not(ancestor::header)]'), 'Hero button only; header, empty state and phone bar are ghost');
        $this->assertSame(1, $this->countNodes($xpath, '//*[@data-mobile-cta]//a['.$this->hasClass('border-line').']'));
        $this->assertNoSkippedLevels($this->headingLevels($xpath));
    }

    public function test_the_phone_bar_on_a_normal_vendor_page_is_the_consultation_link(): void
    {
        $this->product($this->vendor());

        $xpath = $this->dom('/en/vendors/acme');
        $bar = $this->nodes($xpath, '//*[@data-mobile-cta]//a[contains(@href, "source=vendor_page")]');

        $this->assertSame(1, $bar->length);
        $this->assertStringContainsString('bg-red-fill', $bar->item(0)->getAttribute('class'));
    }

    public function test_list_has_one_red_primary_in_the_band_and_none_when_empty(): void
    {
        $this->product($this->vendor());

        $xpath = $this->dom('/en/vendors');
        $red = '(self::a or self::button) and '.$this->hasClass('bg-red-fill');
        $this->assertSame(1, $this->countNodes($xpath, '//main//*['.$red.']'));
        $this->assertSame(1, $this->countNodes($xpath, '//main//*['.$red.'][ancestor::*[@data-hide-mobile-cta]]'));
        $this->assertSame(1, $this->countNodes($xpath, '//main//section['.$this->hasClass('band-surface').']'));

        app(CatalogCache::class)->invalidate();
        Product::withTrashed()->forceDelete();
        $empty = $this->dom('/en/vendors');
        $this->assertSame(1, $this->countNodes($empty, '//main//*['.$red.']'));
        $this->assertSame(0, $this->countNodes($empty, '//main//section['.$this->hasClass('band-surface').']'));
        $this->assertSame(1, $this->countNodes($empty, '//main//h2[normalize-space()="No solutions published yet"]'));
        $this->assertNoSkippedLevels($this->headingLevels($empty));
    }

    public function test_product_page_vendor_card_still_has_the_website_link(): void
    {
        $this->product($this->vendor(), ['slug' => 'demo']);

        $xpath = $this->dom('/en/products/demo');
        $link = $this->nodes($xpath, '//article//a[@href="https://acme.example"]');

        $this->assertSame(1, $link->length);
        $this->assertSame('_blank', $link->item(0)->getAttribute('target'));
        $this->assertStringContainsString('noopener', $link->item(0)->getAttribute('rel'));
        $this->assertSame(0, $this->countNodes($xpath, '//article//img[@data-logo-img]'));
    }
}
