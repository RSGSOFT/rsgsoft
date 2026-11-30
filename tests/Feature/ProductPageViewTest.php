<?php

namespace Tests\Feature;

use App\Enums\FeatureValue;
use App\Enums\IntegrationType;
use App\Enums\PartnerLevel;
use App\Models\Edition;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Integration;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Vendor;
use DOMDocument;
use DOMElement;
use DOMNodeList;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The markup of the product page (catalog spec §5, §9.2): section rendering, headings, one primary per view,
 * the phone sticky bar, gallery, plans. The data rules are pinned in ProductPageTest.
 */
class ProductPageViewTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        return Product::factory()->create(['slug' => 'demo-product', 'name' => 'Demo Product', ...$attributes]);
    }

    private function dom(string $slug = 'demo-product', string $locale = 'en'): DOMXPath
    {
        $html = $this->get('/'.$locale.'/products/'.$slug)->assertOk()->getContent();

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

    private function first(DOMXPath $xpath, string $query): DOMElement
    {
        $node = $this->nodes($xpath, $query)->item(0);
        $this->assertInstanceOf(DOMElement::class, $node, 'No node for '.$query);

        return $node;
    }

    private function fullProduct(): Product
    {
        Storage::fake('public');
        $product = $this->product(['description' => ['en' => "Intro\n\n- One"], 'video_url' => 'https://video.example.com/a']);
        Edition::factory()->recommended()->create(['product_id' => $product->id, 'sort_order' => 1]);
        Edition::factory()->create(['product_id' => $product->id, 'sort_order' => 2]);
        $group = FeatureGroup::factory()->create(['sort_order' => 1]);
        $feature = Feature::factory()->create(['feature_group_id' => $group->id]);
        $product->features()->attach($feature->id, ['value' => FeatureValue::Yes->value]);
        $product->industries()->attach(Industry::factory()->create());
        Storage::disk('public')->put('products/1/brochure/b.pdf', str_repeat('x', 2048));
        $product->update(['brochure' => 'products/1/brochure/b.pdf']);

        return $product;
    }

    public function test_the_page_has_one_h1_and_headings_never_skip_a_level(): void
    {
        $this->fullProduct();

        $xpath = $this->dom();

        $this->assertSame(1, $this->countNodes($xpath, '//h1'));
        $this->assertStringContainsString('Demo Product', $this->first($xpath, '//h1')->textContent);

        $previous = 1;
        foreach ($this->nodes($xpath, '//main//*[self::h1 or self::h2 or self::h3 or self::h4]') as $heading) {
            $level = (int) substr($heading->nodeName, 1);
            $this->assertLessThanOrEqual($previous + 1, $level, 'Heading '.trim($heading->textContent).' skips a level');
            $previous = $level;
        }
    }

    public function test_every_section_renders_in_order_with_alternating_bands_and_a_jump_nav(): void
    {
        $this->fullProduct();

        $xpath = $this->dom();

        $ids = [];
        $bands = [];
        foreach ($this->nodes($xpath, '//main/section[@data-band]') as $section) {
            $ids[] = $section->getAttribute('id');
            $bands[] = $section->getAttribute('data-band');
        }

        $this->assertSame(['overview', 'plans', 'features', 'fit', 'implementation', 'materials', 'vendor'], $ids);
        $this->assertSame(['bg', 'surface', 'bg', 'surface', 'bg', 'surface', 'bg'], $bands);

        $links = [];
        foreach ($this->nodes($xpath, '//nav[@aria-label="On this page"]//a') as $link) {
            $links[] = ltrim($link->getAttribute('href'), '#');
        }
        $this->assertSame($ids, $links);

        foreach ($this->nodes($xpath, '//main/section[@data-band]') as $section) {
            $this->assertSame(1, $this->countNodes($xpath, '//*[@id="'.$section->getAttribute('aria-labelledby').'"]'));
        }
    }

    public function test_a_sparse_product_leaves_no_empty_section_and_no_jump_nav(): void
    {
        $this->product(['description' => null]);

        $xpath = $this->dom();

        $ids = [];
        foreach ($this->nodes($xpath, '//main/section[@data-band]') as $section) {
            $ids[] = $section->getAttribute('id');
        }

        $this->assertSame(['implementation', 'vendor'], $ids);
        $this->assertSame(0, $this->countNodes($xpath, '//nav[@aria-label="On this page"]'));
        $this->assertSame(0, $this->countNodes($xpath, '//*[@id="plans" or @id="features" or @id="fit" or @id="materials" or @id="overview"]'));
        $this->assertSame(0, $this->countNodes($xpath, '//*[@data-gallery]'));
    }

    public function test_a_red_button_always_sits_in_a_block_the_phone_bar_hides_for(): void
    {
        $this->fullProduct();

        $xpath = $this->dom();
        $red = '(self::a or self::button) and '.$this->hasClass('bg-red-fill');

        $this->assertGreaterThan(0, $this->countNodes($xpath, '//*['.$red.']'));
        $this->assertSame(0, $this->countNodes($xpath, '//header//a[contains(@href, "source=product_header")]['.$this->hasClass('bg-red-fill').']'), 'The header CTA is ghost on the product page');
        $this->assertSame(1, $this->countNodes($xpath, '//header//a[contains(@href, "source=product_header")]'));
        $this->assertSame(0, $this->countNodes($xpath, '//*['.$red.'][not(ancestor::header)][not(ancestor::*[@data-hide-mobile-cta or @data-mobile-cta])]'));
    }

    public function test_each_view_has_one_primary_in_the_hero_the_final_band_and_the_phone_bar(): void
    {
        $this->fullProduct();

        $xpath = $this->dom();
        $red = '//a['.$this->hasClass('bg-red-fill').']';

        $this->assertSame(1, $this->countNodes($xpath, '//section['.$this->hasClass('band-surface').'][1]'.$red));
        $this->assertSame(1, $this->countNodes($xpath, '//section['.$this->hasClass('panel-dark').']'.$red));
        $this->assertSame(1, $this->countNodes($xpath, '//*[@data-mobile-cta]'.$red));
        $this->assertSame(1, $this->countNodes($xpath, '//*[@id="plans"]'.$red), 'Only the recommended plan is primary');
        $this->assertSame(1, $this->countNodes($xpath, '//*[@id="plans"]//article['.$this->hasClass('border-red').']'));
        $this->assertSame(2, $this->countNodes($xpath, '//*[@id="plans"]//article'));
    }

    public function test_without_a_recommended_plan_every_plan_cta_is_ghost(): void
    {
        $product = $this->product();
        Edition::factory()->count(2)->create(['product_id' => $product->id]);

        $xpath = $this->dom();

        $this->assertSame(2, $this->countNodes($xpath, '//*[@id="plans"]//article//a'));
        $this->assertSame(0, $this->countNodes($xpath, '//*[@id="plans"]//a['.$this->hasClass('bg-red-fill').']'));
        $this->assertSame(0, $this->countNodes($xpath, '//*[@id="plans"]//*[@data-hide-mobile-cta]'));
    }

    public function test_the_hero_cta_group_and_the_final_band_are_hidden_from_the_phone_bar(): void
    {
        $this->product();

        $xpath = $this->dom();

        $this->assertSame(1, $this->countNodes($xpath, '//section['.$this->hasClass('band-surface').'][1]//*[@data-hide-mobile-cta]'));
        $this->assertSame(1, $this->countNodes($xpath, '//section['.$this->hasClass('panel-dark').'][@data-hide-mobile-cta]'));
    }

    public function test_the_sticky_bar_holds_a_primary_and_a_ghost_for_licence_products(): void
    {
        $this->product();

        $xpath = $this->dom();
        $links = $this->nodes($xpath, '//*[@data-mobile-cta]//a');

        $this->assertSame(2, $links->length);
        $this->assertStringContainsString('source=product_sticky&', $links->item(0)->getAttribute('href'));
        $this->assertStringContainsString('bg-red-fill', $links->item(0)->getAttribute('class'));
        $this->assertStringContainsString('source=product_sticky_price&', $links->item(1)->getAttribute('href'));
        $this->assertStringNotContainsString('bg-red-fill', $links->item(1)->getAttribute('class'));
        $this->assertSame('', trim($this->first($xpath, '//*[@data-mobile-cta]')->getAttribute('hidden')));
    }

    public function test_the_sticky_bar_of_a_referral_product_tries_through_go_in_a_new_tab(): void
    {
        $this->product(['sales_model' => 'referral', 'referral_url' => 'https://vendor.example.com/ref']);

        $xpath = $this->dom();
        $links = $this->nodes($xpath, '//*[@data-mobile-cta]//a');

        $this->assertSame(2, $links->length);
        $this->assertStringContainsString('type=consultation', $links->item(0)->getAttribute('href'));
        $this->assertStringEndsWith('/en/go/demo-product', $links->item(1)->getAttribute('href'));
        $this->assertSame('sponsored nofollow noopener', $links->item(1)->getAttribute('rel'));
        $this->assertSame('_blank', $links->item(1)->getAttribute('target'));
        $this->assertStringContainsString('(opens in a new tab)', $links->item(1)->textContent);

        foreach ($this->nodes($xpath, '//a[contains(@href, "/go/")]') as $try) {
            $this->assertSame('sponsored nofollow noopener', $try->getAttribute('rel'));
            $this->assertStringNotContainsString('bg-red-fill', $try->getAttribute('class'), 'Try is always ghost');
        }

        $this->assertStringContainsString("Registration happens on the vendor's site.", (string) $xpath->document->textContent);
    }

    public function test_the_sticky_bar_of_a_coming_soon_product_has_one_full_width_button(): void
    {
        $this->product(['status' => 'coming_soon']);

        $xpath = $this->dom();
        $links = $this->nodes($xpath, '//*[@data-mobile-cta]//a');

        $this->assertSame(1, $links->length);
        $this->assertStringContainsString('Ask about this product', $links->item(0)->textContent);
        $this->assertStringContainsString('w-full', $links->item(0)->getAttribute('class'));
        $this->assertSame(1, $this->countNodes($xpath, '//*['.$this->hasClass('rounded-full').'][contains(., "Coming soon")]'));
    }

    public function test_the_gallery_works_as_plain_links_and_carries_size_and_alt(): void
    {
        Storage::fake('public');
        $product = $this->product();
        ProductImage::factory()->create(['product_id' => $product->id, 'path' => 'p/a.png', 'alt' => ['en' => 'Main screen'], 'sort_order' => 1]);
        ProductImage::factory()->create(['product_id' => $product->id, 'path' => 'p/b.png', 'alt' => null, 'sort_order' => 2]);

        $xpath = $this->dom();

        $main = $this->first($xpath, '//a[@data-gallery-main]');
        $this->assertStringContainsString('p/a.png', $main->getAttribute('href'));
        $image = $this->first($xpath, '//a[@data-gallery-main]/img');
        $this->assertSame('Main screen', $image->getAttribute('alt'));
        $this->assertSame('high', $image->getAttribute('fetchpriority'));
        $this->assertSame('', $image->getAttribute('loading'), 'The main image is the LCP element and is not lazy');
        $this->assertNotSame('', $image->getAttribute('width'));
        $this->assertNotSame('', $image->getAttribute('height'));

        $thumbs = $this->nodes($xpath, '//a[@data-gallery-thumb]');
        $this->assertSame(2, $thumbs->length);
        $this->assertSame('true', $thumbs->item(0)->getAttribute('aria-current'));
        $this->assertFalse($thumbs->item(1)->hasAttribute('aria-current'));
        $this->assertStringContainsString('p/b.png', $thumbs->item(1)->getAttribute('href'));
        $this->assertSame('Demo Product, 2', $thumbs->item(1)->getAttribute('data-alt'));

        foreach ($this->nodes($xpath, '//a[@data-gallery-thumb]/img') as $thumb) {
            $this->assertSame('lazy', $thumb->getAttribute('loading'));
            $this->assertSame('54', $thumb->getAttribute('height'));
        }

        $this->assertSame(1, $this->countNodes($xpath, '//dialog[@data-lightbox]'));
        $this->assertSame(1, $this->countNodes($xpath, '//dialog//button[@data-lightbox-close][@aria-label]'));
        $this->assertSame(1, $this->countNodes($xpath, '//dialog//button[@data-lightbox-prev][@aria-label]'));
        $this->assertSame(1, $this->countNodes($xpath, '//dialog//button[@data-lightbox-next][@aria-label]'));
        $this->assertSame(0, $this->countNodes($xpath, '//dialog//img[@src]'), 'The lightbox loads nothing until it opens');
    }

    public function test_one_image_has_no_thumbs_and_no_arrows(): void
    {
        Storage::fake('public');
        $product = $this->product();
        ProductImage::factory()->create(['product_id' => $product->id, 'path' => 'p/a.png']);

        $xpath = $this->dom();

        $this->assertSame(1, $this->countNodes($xpath, '//a[@data-gallery-main]'));
        $this->assertSame(0, $this->countNodes($xpath, '//a[@data-gallery-thumb]'));
        $this->assertSame(0, $this->countNodes($xpath, '//button[@data-lightbox-prev or @data-lightbox-next]'));
    }

    public function test_a_single_plan_uses_the_wide_card_and_omits_unstated_limits(): void
    {
        $product = $this->product();
        Edition::factory()->exact('1234567')->create([
            'product_id' => $product->id,
            'name' => 'Only plan',
            'limits' => ['users' => 10, 'stores' => null, 'terminals' => 0],
            'includes' => ['en' => ['Line one', 'Line two']],
        ]);

        $xpath = $this->dom();

        $this->assertSame(1, $this->countNodes($xpath, '//*[@id="plans"]//article'));
        $this->assertSame(1, $this->countNodes($xpath, '//*[@id="plans"]//div['.$this->hasClass('md:grid-cols-2').']'));
        $this->assertSame(1, $this->countNodes($xpath, '//*[@id="plans"]//dl/div'));
        $this->assertStringContainsString('Users', $this->first($xpath, '//*[@id="plans"]//dl')->textContent);
        $this->assertSame(2, $this->countNodes($xpath, '//*[@id="plans"]//article//li'));
        $this->assertStringContainsString('edition='.Edition::first()->slug, $this->first($xpath, '//*[@id="plans"]//article//a')->getAttribute('href'));
        $this->assertSame('Plans', $this->first($xpath, '//*[@id="plans"]//p['.$this->hasClass('eyebrow').']')->textContent);
    }

    public function test_feature_groups_are_details_and_only_the_first_is_open(): void
    {
        $product = $this->product();
        foreach ([1, 2] as $order) {
            $group = FeatureGroup::factory()->create(['name' => ['en' => 'Group '.$order], 'sort_order' => $order]);
            $feature = Feature::factory()->create(['feature_group_id' => $group->id, 'name' => ['en' => 'Feature '.$order]]);
            $product->features()->attach($feature->id, ['value' => FeatureValue::Partial->value, 'note' => ['en' => 'Note '.$order]]);
        }

        $xpath = $this->dom();
        $details = $this->nodes($xpath, '//*[@id="features"]//details');

        $this->assertSame(2, $details->length);
        $this->assertTrue($details->item(0)->hasAttribute('open'));
        $this->assertFalse($details->item(1)->hasAttribute('open'));
        $this->assertSame(2, $this->countNodes($xpath, '//*[@id="features"]//details/summary/h3'));
        $this->assertStringContainsString('Partial', $details->item(0)->textContent);
        $this->assertStringContainsString('Note 2', $details->item(1)->textContent);
    }

    public function test_fit_lists_industries_integrations_by_type_and_hardware_with_a_cross_sell(): void
    {
        $product = $this->product();
        $product->industries()->attach(Industry::factory()->create(['name' => ['en' => 'Retail trade'], 'slug' => 'retail']));
        $product->integrations()->attach(Integration::factory()->create(['name' => 'One C', 'type' => IntegrationType::Accounting])->id, ['note' => ['en' => 'Sync note']]);
        $product->hardwareTypes()->attach(HardwareType::factory()->create(['name' => ['en' => 'Scanner']])->id, ['note' => ['en' => 'Hardware note']]);

        $xpath = $this->dom();

        $this->assertSame(3, $this->countNodes($xpath, '//*[@id="fit"]//h3'));
        $this->assertSame(1, $this->countNodes($xpath, '//*[@id="fit"]//a[contains(@href, "/en/solutions?industry=retail")]'));
        $this->assertStringContainsString('Accounting', $this->first($xpath, '//*[@id="fit"]')->textContent);
        $this->assertStringContainsString('Sync note', $this->first($xpath, '//*[@id="fit"]')->textContent);
        $this->assertStringContainsString('Hardware note', $this->first($xpath, '//*[@id="fit"]')->textContent);
        $this->assertSame(1, $this->countNodes($xpath, '//*[@id="fit"]//a[contains(@href, "/en/auto-id")]'));
    }

    public function test_fit_omits_the_blocks_that_are_empty(): void
    {
        $product = $this->product();
        $product->industries()->attach(Industry::factory()->create());

        $xpath = $this->dom();

        $this->assertSame(1, $this->countNodes($xpath, '//*[@id="fit"]//h3'));
        $this->assertSame(0, $this->countNodes($xpath, '//*[@id="fit"]//a[contains(@href, "/auto-id")]'));
    }

    public function test_materials_link_the_real_brochure_and_open_the_video_in_a_new_tab(): void
    {
        $this->fullProduct();

        $xpath = $this->dom();

        $brochure = $this->first($xpath, '//*[@id="materials"]//a[@download]');
        $this->assertStringContainsString('b.pdf', $brochure->getAttribute('href'));
        $this->assertStringContainsString('PDF · 2 KB', $brochure->textContent);

        $video = $this->first($xpath, '//*[@id="materials"]//a[@target="_blank"]');
        $this->assertSame('https://video.example.com/a', $video->getAttribute('href'));
        $this->assertSame('noopener', $video->getAttribute('rel'));
        $this->assertSame(0, $this->countNodes($xpath, '//iframe'));
    }

    public function test_the_implementation_block_is_an_ordered_list_of_five_steps(): void
    {
        $this->product();

        $xpath = $this->dom();

        $this->assertSame(5, $this->countNodes($xpath, '//*[@id="implementation"]//ol/li'));
        $this->assertStringContainsString('Audit', $this->first($xpath, '//*[@id="implementation"]//ol/li[1]')->textContent);
        $this->assertStringContainsString('Support', $this->first($xpath, '//*[@id="implementation"]//ol/li[5]')->textContent);
    }

    public function test_the_vendor_card_links_to_the_vendor_page_and_shows_the_badge_text(): void
    {
        $vendor = Vendor::factory()->create(['slug' => 'acme', 'name' => 'Acme Soft', 'partner_level' => PartnerLevel::CertifiedPartner, 'website_url' => 'https://acme.example.com']);
        $this->product(['vendor_id' => $vendor->id]);

        $xpath = $this->dom();
        $card = $this->first($xpath, '//*[@id="vendor"]//article');

        $this->assertSame(1, $this->countNodes($xpath, '//*[@id="vendor"]//h3/a[contains(@href, "/en/vendors/acme")]'));
        $this->assertStringContainsString(PartnerLevel::CertifiedPartner->label(), $card->textContent);
        $site = $this->first($xpath, '//*[@id="vendor"]//a[@href="https://acme.example.com"]');
        $this->assertSame('noopener', $site->getAttribute('rel'));
        $this->assertSame('_blank', $site->getAttribute('target'));
    }

    public function test_the_description_is_markdown_in_a_rich_block_and_says_its_language_when_it_falls_back(): void
    {
        $this->product(['description' => ['ru' => "Intro\n\n- One\n- Two"]]);

        $xpath = $this->dom();
        $rich = $this->first($xpath, '//*[@id="overview"]//div['.$this->hasClass('rich').']');

        $this->assertSame('ru', $rich->getAttribute('lang'));
        $this->assertSame(2, $this->countNodes($xpath, '//*[@id="overview"]//div['.$this->hasClass('rich').']//ul/li'));
    }

    public function test_the_final_band_is_the_dark_panel_with_the_primary_and_the_price_ghost(): void
    {
        $this->product();

        $xpath = $this->dom();
        $band = '//section['.$this->hasClass('panel-dark').']';

        $this->assertSame(1, $this->countNodes($xpath, $band.'//h2'));
        $this->assertSame(2, $this->countNodes($xpath, $band.'//a'));
        $this->assertStringContainsString('source=product_final&', $this->first($xpath, $band.'//a[1]')->getAttribute('href'));
        $this->assertStringContainsString('type=price', $this->first($xpath, $band.'//a[2]')->getAttribute('href'));
        $this->assertSame(1, $this->countNodes($xpath, '//section['.$this->hasClass('panel-dark').'][last()]'));
    }

    public function test_hero_shows_the_chips_the_price_and_links_with_the_locale(): void
    {
        $this->product([
            'deployment' => ['cloud'], 'platforms' => ['web'], 'business_sizes' => ['small'], 'ui_languages' => ['uz', 'ru'],
            'price_display' => 'from_price', 'price_from' => '500000', 'currency' => 'UZS', 'price_period' => 'month',
            'tagline' => ['uz' => 'Faqat uzbek'],
        ]);

        $xpath = $this->dom('demo-product', 'ru');
        $hero = '//section['.$this->hasClass('band-surface').'][1]';

        $this->assertStringContainsString('UZ RU', $this->first($xpath, $hero.'//ul/li[last()]')->textContent);
        $this->assertStringContainsString('500', str_replace("\u{00A0}", '', $this->first($xpath, $hero.'//p['.$this->hasClass('font-mono').'][contains(@class, "tabular-nums")]')->textContent));
        $this->assertSame('uz', $this->first($xpath, $hero.'//p[@lang]')->getAttribute('lang'));

        foreach ($this->nodes($xpath, '//main//a[starts-with(@href, "http")][not(@target)]') as $link) {
            $this->assertStringContainsString('/ru/', $link->getAttribute('href').'/');
        }
    }

    public function test_a_hidden_price_shows_no_price_block(): void
    {
        $this->product(['price_display' => 'hidden']);

        $xpath = $this->dom();

        $this->assertSame(0, $this->countNodes($xpath, '//section['.$this->hasClass('band-surface').'][1]//p['.$this->hasClass('tag').'][.="Price"]'));
    }
}
