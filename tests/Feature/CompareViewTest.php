<?php

namespace Tests\Feature;

use App\Enums\FeatureValue;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Models\Product;
use App\Services\PriceFormatter;
use App\Support\CompareSlugs;
use DOMDocument;
use DOMNode;
use DOMNodeList;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The markup of the compare page, the compare toggle and the tray (catalog spec §7, §9.4). The data rules are pinned in
 * CompareTest; the store and tray behaviour live in catalog.js and are not covered here.
 */
class CompareViewTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $slug, array $attributes = []): Product
    {
        return Product::factory()->create(['slug' => $slug, 'name' => 'Name of '.$slug, ...$attributes]);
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

    private function nodes(DOMXPath $xpath, string $query, ?DOMNode $context = null): DOMNodeList
    {
        return $xpath->query($query, $context);
    }

    private function countNodes(DOMXPath $xpath, string $query): int
    {
        return $this->nodes($xpath, $query)->length;
    }

    private function text(DOMNode $node): string
    {
        return trim(preg_replace('/\s+/u', ' ', $node->textContent));
    }

    /**
     * A feature with a value for the given products ([slug => FeatureValue]).
     *
     * @param  array<string, FeatureValue>  $values
     */
    private function featureWith(array $values, string $name = 'Offline mode'): Feature
    {
        $feature = Feature::factory()->create([
            'feature_group_id' => FeatureGroup::factory()->create(['name' => ['en' => 'Sales']])->id,
            'name' => ['en' => $name],
        ]);
        foreach ($values as $slug => $value) {
            Product::query()->where('slug', $slug)->firstOrFail()->features()->attach($feature->id, ['value' => $value, 'note' => null]);
        }

        return $feature;
    }

    // ---- Page structure ----

    public function test_one_h1_and_no_skipped_heading_level(): void
    {
        $this->product('a');
        $this->product('b');
        $this->featureWith(['a' => FeatureValue::Yes]);

        $xpath = $this->dom('/en/compare?p=a,b');

        $this->assertSame(1, $this->countNodes($xpath, '//h1'));
        $previous = 0;
        foreach ($this->nodes($xpath, '//main//*[self::h1 or self::h2 or self::h3 or self::h4]') as $heading) {
            $level = (int) substr($heading->nodeName, 1);
            $this->assertLessThanOrEqual($previous + 1, $level);
            $previous = $level;
        }
        $this->assertSame('2 / 3', $this->text($this->nodes($xpath, '//main//header/p')->item(0)));
    }

    public function test_table_has_caption_sticky_header_scopes_and_explicit_roles(): void
    {
        $this->product('a');
        $this->product('b');
        $this->featureWith(['a' => FeatureValue::Yes]);

        $xpath = $this->dom('/en/compare?p=a,b');

        $this->assertSame(1, $this->countNodes($xpath, '//main//table[@role="table"][contains(@style, "--n: 2")]/caption['.$this->hasClass('sr-only').']'));
        $this->assertSame(1, $this->countNodes($xpath, '//table/thead[@role="rowgroup"]['.$this->hasClass('sticky').'][contains(@class, "top-[65px]")]'));
        $this->assertSame(2, $this->countNodes($xpath, '//table/thead//th[@scope="col"][@role="columnheader"]'));
        $this->assertSame(2, $this->countNodes($xpath, '//table/tbody', 'Overview and one feature group'));
        $this->assertSame(2, $this->countNodes($xpath, '//table/tbody[@role="rowgroup"]/tr[@role="row"]/th[@scope="rowgroup"][@role="rowheader"]'));
        $this->assertSame(['Vendor', 'Price', 'Deployment', 'Platforms', 'Business size', 'Languages', 'Integrations', 'Compatible hardware', 'Offline mode'], array_map(
            fn (DOMNode $node): string => $this->text($node),
            iterator_to_array($this->nodes($xpath, '//table/tbody/tr/th[@scope="row"][@role="rowheader"]')),
        ));
        $this->assertSame(18, $this->countNodes($xpath, '//table/tbody/tr/td[@role="cell"]'));
        $this->assertSame(1, $this->countNodes($xpath, '//table/tfoot[@role="rowgroup"]'));
        $this->assertSame(0, $this->countNodes($xpath, '//table[@class]['.$this->hasClass('overflow-x-auto').']'));
        $this->assertSame(1, $this->countNodes($xpath, '//table[contains(@class, "table-fixed")]'));
    }

    public function test_one_product_table_is_narrow(): void
    {
        $this->product('a');

        $xpath = $this->dom('/en/compare?p=a');

        $this->assertSame(1, $this->countNodes($xpath, '//table[contains(@class, "max-w-[640px]")][contains(@style, "--n: 1")]'));
    }

    // ---- Values ----

    public function test_unknown_has_sr_text_and_never_the_no_label_while_no_has_the_word(): void
    {
        $this->product('has-no');
        $this->product('unknown');
        $this->featureWith(['has-no' => FeatureValue::No]);

        $xpath = $this->dom('/en/compare?p=has-no,unknown');
        $cells = $this->nodes($xpath, '//table/tbody[2]/tr/td');

        $this->assertSame(2, $cells->length);
        $no = $cells->item(0);
        $this->assertSame('No', $this->text($no));
        $this->assertSame(1, $this->nodes($xpath, './/svg[@aria-hidden="true"]', $no)->length);

        $unknown = $cells->item(1);
        $this->assertSame(0, $this->nodes($xpath, './/svg', $unknown)->length, 'Unknown has no icon');
        $this->assertSame('—', $this->text($this->nodes($xpath, './/span[@aria-hidden="true"]', $unknown)->item(0)));
        $this->assertSame('Not specified', $this->text($this->nodes($xpath, './/span['.$this->hasClass('sr-only').']', $unknown)->item(0)));
        $this->assertDoesNotMatchRegularExpression('/\bNo\b/', $this->text($unknown));
    }

    public function test_every_value_has_a_word_and_a_mark(): void
    {
        foreach (FeatureValue::cases() as $value) {
            $slug = 'p-'.$value->value;
            $this->product($slug);
            $this->featureWith([$slug => $value], 'Feature '.$value->value);

            $xpath = $this->dom('/en/compare?p='.$slug);
            $cell = $this->nodes($xpath, '//table/tbody[2]/tr/td')->item(0);

            $this->assertSame($value->label(), $this->text($cell));
            $this->assertSame(1, $this->nodes($xpath, './/svg', $cell)->length);
        }
    }

    public function test_legend_is_always_shown_in_table_order(): void
    {
        $this->product('a');

        $items = $this->nodes($this->dom('/en/compare?p=a'), '//main//ul[not(ancestor::table)]/li');

        $this->assertSame(
            ['Yes', 'Partial', 'Paid add-on', 'No', '— Not specified: ask us'],
            array_map(fn (DOMNode $node): string => $this->text($node), iterator_to_array($items)),
        );
    }

    public function test_note_sits_under_the_value(): void
    {
        $product = $this->product('a');
        $feature = $this->featureWith([]);
        $product->features()->attach($feature->id, ['value' => FeatureValue::Partial, 'note' => ['en' => 'Only on Android']]);

        $this->assertSame(1, $this->countNodes($this->dom('/en/compare?p=a'), '//table/tbody[2]//td/p['.$this->hasClass('text-muted').'][normalize-space()="Only on Android"]'));
    }

    public function test_no_feature_data_shows_the_muted_line_and_only_the_overview(): void
    {
        $this->product('a');

        $xpath = $this->dom('/en/compare?p=a');

        $this->assertSame(1, $this->countNodes($xpath, '//table/tbody'));
        $this->assertSame(1, $this->countNodes($xpath, '//main//p['.$this->hasClass('text-muted').'][normalize-space()="Feature data is still being added. Ask us for details."]'));
    }

    // ---- Price cell ----

    public function test_coming_soon_price_cell_is_a_pill_and_hidden_price_is_a_link(): void
    {
        Product::factory()->fromPrice('1200000')->create(['slug' => 'live']);
        Product::factory()->comingSoon()->fromPrice('1200000')->create(['slug' => 'soon']);
        Product::factory()->priceHidden()->create(['slug' => 'hidden']);

        $xpath = $this->dom('/en/compare?p=live,soon,hidden');
        $liveText = app(PriceFormatter::class)->forProduct(Product::query()->where('slug', 'live')->firstOrFail())->text();
        $cells = $this->nodes($xpath, '//table/tbody[1]/tr[th[normalize-space()="Price"]]/td');

        $this->assertSame(str_replace("\u{a0}", ' ', $liveText), str_replace("\u{a0}", ' ', $this->text($cells->item(0))));
        $this->assertNotSame('', $liveText);
        $this->assertSame('Coming soon', $this->text($cells->item(1)));
        $this->assertSame(1, $this->nodes($xpath, './span['.$this->hasClass('rounded-full').']', $cells->item(1))->length);
        $this->assertSame(0, $this->nodes($xpath, './/a', $cells->item(1))->length);
        $link = $this->nodes($xpath, './/a', $cells->item(2));
        $this->assertSame(1, $link->length);
        $this->assertSame('Request a price', $this->text($link->item(0)));
        $this->assertStringContainsString('source=compare_column', $link->item(0)->getAttribute('href'));
    }

    // ---- Remove, clear, missing ----

    public function test_remove_links_are_real_links_with_a_48px_target(): void
    {
        $this->product('a');
        $this->product('b');

        $xpath = $this->dom('/en/compare?p=a,b');
        $links = $this->nodes($xpath, '//table/thead//a[@data-compare-remove]');

        $this->assertSame(2, $links->length);
        $this->assertSame(CompareSlugs::url(['b']), $links->item(0)->getAttribute('href'));
        $this->assertSame('Remove Name of a from compare', $links->item(0)->getAttribute('aria-label'));
        $this->assertSame('a', $links->item(0)->getAttribute('data-slug'));
        $this->assertSame(CompareSlugs::url(['a']), $links->item(1)->getAttribute('href'));
        $this->assertStringContainsString('size-12', $links->item(0)->getAttribute('class'));
    }

    public function test_removing_the_last_product_links_to_the_bare_page(): void
    {
        $this->product('a');

        $link = $this->nodes($this->dom('/en/compare?p=a'), '//table/thead//a[@data-compare-remove]')->item(0);

        $this->assertSame(route('compare', ['locale' => 'en']), $link->getAttribute('href'));
    }

    public function test_clear_is_a_link_to_the_bare_page_and_add_hides_at_three(): void
    {
        foreach (['a', 'b', 'c'] as $slug) {
            $this->product($slug);
        }

        $two = $this->dom('/en/compare?p=a,b');
        $this->assertSame(route('compare', ['locale' => 'en']), $this->nodes($two, '//main//a[@data-compare-clear]')->item(0)->getAttribute('href'));
        $this->assertSame(1, $this->countNodes($two, '//main//a[normalize-space()="Add a product"]'));

        $three = $this->dom('/en/compare?p=a,b,c');
        $this->assertSame(0, $this->countNodes($three, '//main//a[normalize-space()="Add a product"]'));
        $this->assertSame(1, $this->countNodes($three, '//main//a[@data-compare-clear]'));
    }

    public function test_missing_slugs_ride_on_the_status_message(): void
    {
        $this->product('a');

        $xpath = $this->dom('/en/compare?p=a,ghost,other');
        $status = $this->nodes($xpath, '//main//*[@data-compare-missing]');

        $this->assertSame(1, $status->length);
        $this->assertSame('ghost,other', $status->item(0)->getAttribute('data-compare-missing'));
        $this->assertSame('status', $status->item(0)->getAttribute('role'));
        $this->assertSame('2 products are no longer available', $this->text($status->item(0)));
    }

    public function test_when_every_slug_is_dropped_the_message_and_data_remain_without_a_table(): void
    {
        $xpath = $this->dom('/en/compare?p=ghost');

        $this->assertSame('ghost', $this->nodes($xpath, '//main//*[@data-compare-missing]')->item(0)->getAttribute('data-compare-missing'));
        $this->assertSame(0, $this->countNodes($xpath, '//table'));
        $this->assertSame(1, $this->countNodes($xpath, '//main//h2[normalize-space()="Nothing to compare yet"]'));
    }

    public function test_page_carries_the_locale_url_for_the_script(): void
    {
        $this->assertSame('/ru/compare', $this->nodes($this->dom('/ru/compare'), '//*[@data-compare-page]')->item(0)->getAttribute('data-url'));
    }

    // ---- Actions and the single primary ----

    public function test_footer_actions_are_ghost_and_the_help_band_holds_the_only_primary(): void
    {
        $this->product('a');
        Product::factory()->comingSoon()->create(['slug' => 'b']);

        $xpath = $this->dom('/en/compare?p=a,b');
        $actions = $this->nodes($xpath, '//table/tfoot//a');

        $this->assertSame(2, $actions->length);
        foreach ($actions as $action) {
            $this->assertStringContainsString('bg-surface', $action->getAttribute('class'));
            $this->assertStringNotContainsString('bg-red-fill', $action->getAttribute('class'));
            $this->assertStringContainsString('source=compare_column', $action->getAttribute('href'));
        }
        $this->assertStringContainsString('Name of a:', $this->text($actions->item(0)));
        $this->assertStringContainsString('Request a demo', $this->text($actions->item(0)));
        $this->assertStringContainsString('Ask about this product', $this->text($actions->item(1)));

        $primaries = $this->nodes($xpath, '//main//a['.$this->hasClass('bg-red-fill').']');
        $this->assertSame(1, $primaries->length);
        $this->assertStringContainsString('source=compare_help', $primaries->item(0)->getAttribute('href'));
        $this->assertSame(1, $this->countNodes($xpath, '//main//*[@data-hide-mobile-cta]//a['.$this->hasClass('bg-red-fill').']'));
        $header = $this->nodes($xpath, '//header//a[contains(@href, "source=compare_help")]');
        $this->assertSame(1, $header->length);
        $this->assertStringNotContainsString('bg-red-fill', $header->item(0)->getAttribute('class'));
    }

    public function test_referral_action_opens_a_new_tab_with_the_sponsored_rel(): void
    {
        Product::factory()->referral()->create(['slug' => 'ref', 'name' => 'Referral product']);

        $xpath = $this->dom('/en/compare?p=ref');
        $action = $this->nodes($xpath, '//table/tfoot//a')->item(0);

        $this->assertSame(route('products.go', ['locale' => 'en', 'slug' => 'ref']), $action->getAttribute('href'));
        $this->assertSame('sponsored nofollow noopener', $action->getAttribute('rel'));
        $this->assertSame('_blank', $action->getAttribute('target'));
        $this->assertSame(1, $this->nodes($xpath, './/svg', $action)->length);
        $this->assertStringContainsString('(opens in a new tab)', $this->text($action));
        $this->assertSame(1, $this->countNodes($xpath, '//table/tfoot//a[@rel]'));
    }

    // ---- Empty state ----

    public function test_empty_state_has_a_primary_browse_and_a_ghost_consultation(): void
    {
        $xpath = $this->dom('/en/compare');

        $this->assertSame(0, $this->countNodes($xpath, '//table'));
        $this->assertSame(0, $this->countNodes($xpath, '//*[@data-compare-missing]'));
        $this->assertSame(1, $this->countNodes($xpath, '//main//h1'));
        $browse = $this->nodes($xpath, '//main//a['.$this->hasClass('bg-red-fill').']');
        $this->assertSame(1, $browse->length);
        $this->assertSame('Browse solutions', $this->text($browse->item(0)));
        $this->assertSame(route('solutions.index', ['locale' => 'en']), $browse->item(0)->getAttribute('href'));
        $ghost = $this->nodes($xpath, '//main//*[@data-hide-mobile-cta]//a[contains(@href, "source=compare_help")]');
        $this->assertSame(1, $ghost->length);
        $this->assertStringNotContainsString('bg-red-fill', $ghost->item(0)->getAttribute('class'));
        $this->assertSame(1, $this->countNodes($xpath, '//*[@data-compare-page]'));
    }

    // ---- Toggle and tray ----

    /**
     * @return array<string, array{string}>
     */
    public static function pagesWithCards(): array
    {
        return ['list' => ['list'], 'category' => ['category'], 'vendor' => ['vendor'], 'product' => ['product']];
    }

    private function urlFor(string $page, Product $product): string
    {
        return match ($page) {
            'list' => '/en/solutions',
            'category' => '/en/solutions/'.$product->category->slug,
            'vendor' => '/en/vendors/'.$product->vendor->slug,
            'product' => '/en/products/'.$product->slug,
        };
    }

    #[DataProvider('pagesWithCards')]
    public function test_toggle_and_tray_are_on_catalog_pages(string $page): void
    {
        $product = $this->product('tick-me');

        $xpath = $this->dom($this->urlFor($page, $product));

        $boxes = $this->nodes($xpath, '//main//input[@data-compare-toggle]');
        $this->assertGreaterThanOrEqual(1, $boxes->length);
        $box = $boxes->item(0);
        $this->assertSame('checkbox', $box->getAttribute('type'));
        $this->assertSame('off', $box->getAttribute('autocomplete'));
        $this->assertSame('tick-me', $box->getAttribute('data-slug'));
        $this->assertSame('Name of tick-me', $box->getAttribute('data-name'));
        $label = $box->parentNode;
        $this->assertSame('label', $label->nodeName);
        $this->assertTrue($label->hasAttribute('data-compare-ui'));
        $this->assertStringContainsString('min-h-12', $label->getAttribute('class'));
        $this->assertSame('Compare Name of tick-me', $this->text($label));
        $this->assertSame('Name of tick-me', $this->text($this->nodes($xpath, './span['.$this->hasClass('sr-only').']', $label)->item(0)));

        $tray = $this->nodes($xpath, '//aside[@data-compare-tray]');
        $this->assertSame(1, $tray->length);
        $this->assertTrue($tray->item(0)->hasAttribute('hidden'));
        $this->assertTrue($tray->item(0)->hasAttribute('data-compare-ui'));
        $this->assertSame('Compare list', $tray->item(0)->getAttribute('aria-label'));
        $this->assertSame('/en/compare', $tray->item(0)->getAttribute('data-url'));
        $this->assertSame('Remove :name from compare', $tray->item(0)->getAttribute('data-remove'));
        $this->assertSame($page === 'product', $tray->item(0)->hasAttribute('data-md-only'));
        $this->assertStringContainsString('z-20', $tray->item(0)->getAttribute('class'));
        $this->assertSame(1, $this->countNodes($xpath, '//main//*[@role="status"][@data-compare-status]'), 'One status region per page');
    }

    public function test_product_page_shows_the_compare_link_for_the_script_to_reveal(): void
    {
        $product = $this->product('tick-me');

        $xpath = $this->dom('/en/products/tick-me');
        $link = $this->nodes($xpath, '//main//a[@data-compare-link]');

        $this->assertSame(1, $link->length);
        $this->assertTrue($link->item(0)->hasAttribute('hidden'));
        $this->assertSame('Compare (:count)', $link->item(0)->getAttribute('data-text'));
        $this->assertSame('/en/compare', $link->item(0)->getAttribute('href'));
        $this->assertSame(1, $this->countNodes($xpath, '//section[1]//input[@data-compare-toggle]'), 'The hero holds the toggle: '.$product->slug);
    }

    public function test_the_list_card_toggle_sits_in_the_actions_row_and_the_card_can_show_the_in_compare_state(): void
    {
        $this->product('tick-me');

        $xpath = $this->dom('/en/solutions');

        $this->assertSame(1, $this->countNodes($xpath, '//main//article['.$this->hasClass('product-card').'][contains(@class, "data-[in-compare]:border-red")]//label[input[@data-compare-toggle]]'));
    }

    public function test_home_has_no_toggle_and_no_tray(): void
    {
        $this->product('tick-me', ['is_featured' => true]);

        $xpath = $this->dom('/en');

        $this->assertSame(0, $this->countNodes($xpath, '//input[@data-compare-toggle]'));
        $this->assertSame(0, $this->countNodes($xpath, '//*[@data-compare-tray]'));
        $this->assertSame(0, $this->countNodes($xpath, '//*[@data-compare-ui]'));
    }

    public function test_card_can_leave_the_toggle_out(): void
    {
        app()->setLocale('en');
        URL::defaults(['locale' => 'en']);
        $product = Product::query()->forCard()->findOrFail($this->product('tick-me')->id);

        $with = Blade::render('<x-product-card :product="$product" />', ['product' => $product]);
        $without = Blade::render('<x-product-card :product="$product" :compare="false" />', ['product' => $product]);

        $this->assertStringContainsString('data-compare-toggle', $with);
        $this->assertStringNotContainsString('data-compare-toggle', $without);
    }

    public function test_compare_page_has_no_tray_and_no_toggle(): void
    {
        $this->product('a');

        foreach (['/en/compare', '/en/compare?p=a'] as $url) {
            $xpath = $this->dom($url);
            $this->assertSame(0, $this->countNodes($xpath, '//*[@data-compare-tray]'));
            $this->assertSame(0, $this->countNodes($xpath, '//input[@data-compare-toggle]'));
        }
    }

    public function test_head_sets_the_js_class_before_the_stylesheet(): void
    {
        $content = $this->get('/en/compare')->assertOk()->getContent();

        $this->assertLessThan(strpos($content, '<link rel="stylesheet"') ?: PHP_INT_MAX, strpos($content, "classList.add('js')"));
        $this->assertStringContainsString('noindex', $content);
    }
}
