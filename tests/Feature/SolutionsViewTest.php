<?php

namespace Tests\Feature;

use App\Enums\BusinessSize;
use App\Enums\Deployment;
use App\Enums\Platform;
use App\Models\Category;
use App\Models\Industry;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Vendor;
use App\Services\CatalogCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Rendered HTML of the solutions list and the product card (catalog spec §3, §4, §9.1).
 */
class SolutionsViewTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $slug, array $attributes = []): Product
    {
        return Product::factory()->create(['slug' => $slug, 'name' => $slug, ...$attributes]);
    }

    /**
     * The card exactly as the list renders it.
     */
    private function cardHtml(Product $product, ?int $index = null, string $locale = 'en'): string
    {
        app()->setLocale($locale);
        URL::defaults(['locale' => $locale]);

        $fresh = Product::query()->forCard()->findOrFail($product->id);

        return Blade::render('<x-product-card :product="$product" :index="$index" />', ['product' => $fresh, 'index' => $index]);
    }

    /**
     * A filterable catalog: two products with two deployments, so the panel renders.
     */
    private function filterableCatalog(): void
    {
        $this->product('cloud-one', ['deployment' => [Deployment::Cloud], 'sort_order' => 1]);
        $this->product('hybrid-one', ['deployment' => [Deployment::Hybrid], 'sort_order' => 2]);
    }

    // ---- Card variants ----

    public function test_licence_card_has_one_link_a_hidden_details_label_and_no_red_button(): void
    {
        $html = $this->cardHtml(Product::factory()->fromPrice('1200000')->create(['slug' => 'licence', 'name' => 'Licence']));

        $this->assertSame(1, substr_count($html, '<a '));
        $this->assertStringContainsString('href="'.url('/en/products/licence').'"', $html);
        $this->assertStringContainsString('<span aria-hidden="true"', $html);
        $this->assertStringContainsString('Details', $html);
        $this->assertStringContainsString("from 1\u{00A0}200\u{00A0}000 UZS / month", $html);
        $this->assertStringNotContainsString('bg-red-fill', $html);
        $this->assertStringNotContainsString('rel="sponsored', $html);
        $this->assertStringContainsString('after:inset-0', $html);
    }

    public function test_revenue_share_card_is_identical_to_the_licence_card(): void
    {
        $vendor = Vendor::factory()->create();
        $category = Category::factory()->create();
        $make = fn (string $slug, $state) => $state->create([
            'slug' => $slug, 'name' => 'Same name', 'vendor_id' => $vendor->id, 'category_id' => $category->id,
            'tagline' => ['en' => 'Same tagline'], 'deployment' => [Deployment::Cloud], 'platforms' => [Platform::Web],
        ]);

        $licence = $this->cardHtml($make('same-slug-a', Product::factory()->fromPrice('100')));
        $share = $this->cardHtml($make('same-slug-b', Product::factory()->revenueShare()->fromPrice('100')));

        $this->assertSame($licence, str_replace('same-slug-b', 'same-slug-a', $share));
    }

    public function test_referral_card_has_a_ghost_try_link_to_go_and_no_vendor_url(): void
    {
        $html = $this->cardHtml(Product::factory()->referral('https://vendor.example.com/signup?ref=abc')->create(['slug' => 'ref', 'name' => 'Ref']));

        $this->assertStringContainsString('href="'.url('/en/go/ref').'"', $html);
        $this->assertMatchesRegularExpression('~<a href="[^"]*/en/go/ref" rel="sponsored nofollow noopener" target="_blank"~', $html);
        $this->assertStringContainsString('(opens in a new tab)', $html);
        $this->assertStringContainsString('Try', $html);
        $this->assertStringNotContainsString('vendor.example.com', $html);
        $this->assertStringNotContainsString('bg-red-fill', $html);
        $this->assertSame(2, substr_count($html, '<a '));
    }

    public function test_hidden_price_card_shows_a_request_price_link(): void
    {
        $html = $this->cardHtml(Product::factory()->priceHidden()->create(['slug' => 'hid', 'name' => 'Hid']));

        $this->assertStringContainsString('Request a price', $html);
        $this->assertStringContainsString('type=price&amp;source=card_price&amp;product=hid', $html);
        $this->assertStringNotContainsString('Price on request', $html);
    }

    public function test_on_request_card_shows_muted_text_not_a_link(): void
    {
        $html = $this->cardHtml($this->product('req', ['name' => 'Req']));

        $this->assertStringContainsString('Price on request', $html);
        $this->assertStringContainsString('font-normal text-muted', $html);
        $this->assertSame(1, substr_count($html, '<a '));
    }

    public function test_coming_soon_card_has_the_pill_an_ask_link_and_no_price_or_try(): void
    {
        $html = $this->cardHtml(Product::factory()->comingSoon()->referral()->fromPrice('7777777')->create(['slug' => 'soon', 'name' => 'Soon']));

        $this->assertStringContainsString('Coming soon', $html);
        $this->assertStringContainsString('type=consultation&amp;source=card_ask&amp;product=soon', $html);
        $this->assertStringContainsString('>Ask</a>', $html);
        $this->assertStringNotContainsString('7777777', $html);
        $this->assertStringNotContainsString("7\u{00A0}777", $html);
        $this->assertStringNotContainsString('/go/', $html);
        $this->assertStringNotContainsString('Request a price', $html);
    }

    public function test_card_without_image_or_logo_keeps_the_stage_and_shows_a_monogram(): void
    {
        $html = $this->cardHtml($this->product('mono', ['name' => 'My Shop']));

        $this->assertStringContainsString('aspect-video', $html);
        $this->assertStringNotContainsString('data-has-image', $html);
        $this->assertStringContainsString('>MS</span>', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    public function test_single_word_name_monogram_uses_two_letters(): void
    {
        $this->assertStringContainsString('>MO</span>', $this->cardHtml($this->product('moy', ['name' => 'Moysklad'])));
    }

    public function test_card_with_image_fills_the_stage_and_loads_lazily_after_the_first_three(): void
    {
        Storage::fake('public');
        $product = $this->product('pic');
        ProductImage::factory()->for($product)->create(['path' => 'products/1/images/pic.png']);
        Storage::disk('public')->put('products/1/images/thumbs/pic-480.webp', 'x');
        Storage::disk('public')->put('products/1/images/thumbs/pic-800.webp', 'x');

        $first = $this->cardHtml($product, 0);
        $this->assertStringContainsString('data-has-image', $first);
        $this->assertStringContainsString('absolute inset-0 size-full object-contain', $first);
        $this->assertStringContainsString('pic-480.webp 480w', $first);
        $this->assertStringContainsString('width="480" height="270"', $first);
        $this->assertStringContainsString('alt=""', $first);
        $this->assertStringContainsString('fetchpriority="high"', $first);
        $this->assertStringNotContainsString('loading="lazy"', $first);

        $third = $this->cardHtml($product, 2);
        $this->assertStringNotContainsString('fetchpriority', $third);
        $this->assertStringNotContainsString('loading="lazy"', $third);

        $fourth = $this->cardHtml($product, 3);
        $this->assertStringContainsString('loading="lazy"', $fourth);
        $this->assertStringContainsString('loading="lazy"', $this->cardHtml($product));
    }

    public function test_vendor_logo_sits_on_a_plate_with_the_vendor_name_as_alt(): void
    {
        Storage::fake('public');
        $vendor = Vendor::factory()->create(['name' => 'Acme Soft', 'logo' => 'vendors/acme.png']);

        $html = $this->cardHtml($this->product('logo', ['vendor_id' => $vendor->id]));

        $this->assertStringContainsString('alt="Acme Soft"', $html);
        $this->assertStringContainsString('bg-plate', $html);
    }

    public function test_vendor_without_logo_shows_its_name_as_a_tag(): void
    {
        $vendor = Vendor::factory()->create(['name' => 'Plain Vendor', 'logo' => null]);

        $html = $this->cardHtml($this->product('nologo', ['vendor_id' => $vendor->id]));

        $this->assertMatchesRegularExpression('~<span class="tag[^"]*">Plain Vendor</span>~', $html);
    }

    public function test_tagline_from_another_locale_carries_its_lang(): void
    {
        $own = $this->cardHtml($this->product('own', ['tagline' => ['en' => 'Own text']]));
        $this->assertStringContainsString('line-clamp-3', $own);
        $this->assertDoesNotMatchRegularExpression('~<p\s+lang="[a-z]+"~', $own);

        $fallback = $this->cardHtml($this->product('fb', ['tagline' => ['ru' => 'Только русский']]));
        $this->assertMatchesRegularExpression('~<p\s+lang="ru"\s+class="line-clamp-3~', $fallback);

        $none = $this->cardHtml($this->product('none', ['tagline' => null]));
        $this->assertStringNotContainsString('line-clamp-3', $none);
    }

    public function test_empty_platforms_and_languages_leave_no_chip_and_no_dash(): void
    {
        $html = $this->cardHtml($this->product('bare', ['deployment' => [], 'platforms' => [], 'ui_languages' => []]));

        $this->assertStringNotContainsString('rounded-full border border-line', $html);
        $this->assertStringNotContainsString('—', $html);
    }

    public function test_chips_cap_platforms_at_three_and_list_languages_as_codes(): void
    {
        $html = $this->cardHtml($this->product('chips', [
            'deployment' => [Deployment::Cloud],
            'platforms' => [Platform::Windows, Platform::Macos, Platform::Linux, Platform::Android, Platform::Ios],
            'ui_languages' => ['uz', 'ru', 'en', 'kk'],
        ]));

        $this->assertStringContainsString('>Cloud</li>', $html);
        $this->assertStringContainsString('>Windows</li>', $html);
        $this->assertStringContainsString('>Linux</li>', $html);
        $this->assertStringNotContainsString('>Android</li>', $html);
        $this->assertStringContainsString('<span aria-hidden="true">+2</span><span class="sr-only">2 more</span>', $html);
        $this->assertStringContainsString('UZ RU EN <span aria-hidden="true">+1</span>', $html);
    }

    public function test_long_name_is_not_clamped_and_wraps(): void
    {
        $name = str_repeat('Очень длинное название ', 4);
        $html = $this->cardHtml($this->product('long', ['name' => $name]), 0, 'ru');

        $this->assertStringContainsString('[overflow-wrap:anywhere]', $html);
        $this->assertStringContainsString(trim($name), html_entity_decode($html));
        $this->assertStringNotContainsString('line-clamp-1', $html);
    }

    public function test_card_links_carry_the_current_locale(): void
    {
        $this->product('loc');

        foreach (['uz', 'ru', 'en'] as $locale) {
            $this->get("/{$locale}/solutions")->assertOk()->assertSee('href="'.url("/{$locale}/products/loc").'"', false);
        }
    }

    public function test_status_pill_supports_coming_soon_with_the_enum_label(): void
    {
        app()->setLocale('en');

        $html = Blade::render('<x-status-pill status="coming_soon" />');

        $this->assertStringContainsString('Coming soon', $html);
        $this->assertStringContainsString('bg-surface text-muted', $html);
    }

    // ---- Page: header, rail, count ----

    public function test_page_has_one_h1_breadcrumbs_and_count(): void
    {
        $this->product('a');
        $this->product('b');

        $html = $this->get('/en/solutions')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('aria-label="Breadcrumbs"', $html);
        $this->assertMatchesRegularExpression('~aria-current="page"\s+class="inline-flex min-h-12~', $html);
        $this->assertStringContainsString('2 solutions', $html);
    }

    public function test_count_uses_russian_plural_forms(): void
    {
        foreach ([1, 2, 5] as $count) {
            Product::factory()->count($count - Product::count())->create();
            app(CatalogCache::class)->invalidate();
            $expected = [1 => '1 решение', 2 => '2 решения', 5 => '5 решений'][$count];
            $this->get('/ru/solutions')->assertOk()->assertSee($expected);
        }
    }

    public function test_category_page_shows_name_intro_and_breadcrumb_chain(): void
    {
        $parent = Category::factory()->create(['slug' => 'retail', 'name' => ['en' => 'Retail']]);
        $child = Category::factory()->childOf($parent)->create([
            'slug' => 'pos', 'name' => ['en' => 'POS'], 'description' => ['en' => 'Cash desks for shops.'],
        ]);
        $this->product('a', ['category_id' => $child->id]);

        $response = $this->get('/en/solutions/pos')->assertOk();

        $response->assertSee('<h1', false)->assertSee('Cash desks for shops.')->assertSee('href="'.url('/en/solutions/retail').'"', false);
        $this->assertStringContainsString('aria-current="page"', $response->getContent());
    }

    public function test_category_without_description_renders_no_intro(): void
    {
        $category = Category::factory()->create(['slug' => 'pos', 'description' => null]);
        $this->product('a', ['category_id' => $category->id]);

        $this->get('/en/solutions/pos')->assertOk()->assertDontSee('whitespace-pre-line', false);
    }

    public function test_category_rail_marks_the_current_chip_and_keeps_filters(): void
    {
        $first = Category::factory()->create(['slug' => 'first', 'name' => ['en' => 'First'], 'sort_order' => 1]);
        $second = Category::factory()->create(['slug' => 'second', 'name' => ['en' => 'Second'], 'sort_order' => 2]);
        Category::factory()->create(['slug' => 'empty', 'name' => ['en' => 'Empty Cat'], 'sort_order' => 3]);
        $this->product('a', ['category_id' => $first->id]);
        $this->product('b', ['category_id' => $second->id]);

        $html = $this->get('/en/solutions/second?sort=name')->assertOk()->getContent();

        $this->assertStringContainsString('aria-label="Categories"', $html);
        $this->assertMatchesRegularExpression('~<a href="[^"]*/en/solutions/second\?sort=name"\s+aria-current="page"\s+class="[^"]*bg-red-fill~', $html);
        $this->assertStringContainsString('/en/solutions/first?sort=name', $html);
        $this->assertStringNotContainsString('Empty Cat', $html);
    }

    public function test_child_rail_renders_under_the_parent_rail(): void
    {
        $parent = Category::factory()->create(['slug' => 'parent', 'sort_order' => 1]);
        $other = Category::factory()->create(['slug' => 'other', 'sort_order' => 2]);
        $child = Category::factory()->childOf($parent)->create(['slug' => 'kid', 'name' => ['en' => 'Kid One']]);
        $this->product('a', ['category_id' => $child->id]);
        $this->product('b', ['category_id' => $other->id]);

        $html = $this->get('/en/solutions/parent')->assertOk()->getContent();

        $this->assertStringContainsString('aria-label="Subcategories"', $html);
        $this->assertStringContainsString('Kid One', $html);
    }

    public function test_rail_is_absent_with_one_category(): void
    {
        $this->product('a');

        $this->get('/en/solutions')->assertOk()->assertDontSee('aria-label="Categories"', false);
    }

    // ---- Filter form, no JS ----

    public function test_filter_form_is_a_get_form_with_named_checkboxes_and_an_apply_button(): void
    {
        $this->filterableCatalog();

        $html = $this->get('/en/solutions?deployment=cloud')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'id="filter-form"'));
        $this->assertMatchesRegularExpression('~<form id="filter-form" method="get" action="'.preg_quote(url('/en/solutions'), '~').'#results"~', $html);
        $this->assertMatchesRegularExpression('~<input type="checkbox" class="check" name="deployment\[\]" value="cloud" checked>~', $html);
        $this->assertMatchesRegularExpression('~<input type="checkbox" class="check" name="deployment\[\]" value="hybrid"\s*>~', $html);
        $this->assertStringContainsString('type="submit"', $html);
        $this->assertStringContainsString('Apply', $html);
        $this->assertStringContainsString('<legend class="sr-only">Deployment</legend>', $html);
        $this->assertMatchesRegularExpression('~<details\s+open~', $html);
    }

    public function test_form_keeps_a_non_default_sort_in_a_hidden_input(): void
    {
        $this->filterableCatalog();

        $this->get('/en/solutions?sort=name')->assertSee('<input type="hidden" name="sort" value="name">', false);
        $this->get('/en/solutions')->assertDontSee('name="sort"', false);
    }

    public function test_priced_checkbox_is_named_priced_and_comes_last(): void
    {
        $this->product('priced', ['price_display' => 'from_price', 'price_from' => '100', 'deployment' => [Deployment::Cloud]]);
        $this->product('request', ['deployment' => [Deployment::Hybrid]]);

        $html = $this->get('/en/solutions?priced=1')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~name="priced" value="1" checked~', $html);
        $this->assertGreaterThan(strpos($html, 'name="deployment[]"'), strpos($html, 'name="priced"'));
        $this->assertGreaterThan(strpos($html, 'name="priced"'), strpos($html, 'data-apply'));
    }

    public function test_group_titles_and_option_counts_render(): void
    {
        $this->product('a', ['business_sizes' => [BusinessSize::Small], 'deployment' => [Deployment::Cloud]]);
        $this->product('b', ['business_sizes' => [BusinessSize::Medium], 'deployment' => [Deployment::Cloud]]);

        $html = $this->get('/ru/solutions?size=small')->assertOk()->getContent();

        $this->assertStringContainsString('Размер бизнеса', $html);
        $this->assertStringContainsString('text-red-text">1</span>', $html);
    }

    public function test_without_filter_groups_there_is_no_panel_no_filters_button_and_no_sheet(): void
    {
        $this->product('only', [
            'deployment' => [Deployment::Cloud], 'platforms' => [Platform::Web], 'business_sizes' => [BusinessSize::Small],
        ]);

        $html = $this->get('/en/solutions')->assertOk()->getContent();

        foreach (['id="filter-form"', 'id="filters"', 'data-filter-open', 'filter-sheet', 'lg:grid-cols-[240px'] as $needle) {
            $this->assertStringNotContainsString($needle, $html);
        }
        $this->assertStringContainsString('lg:grid-cols-3', $html);
    }

    public function test_filters_button_is_a_link_to_the_panel_and_the_sheet_is_a_dialog(): void
    {
        $this->filterableCatalog();

        $html = $this->get('/en/solutions?deployment=cloud')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~<a href="\#filters" data-filter-open aria-controls="filter-sheet"~', $html);
        $this->assertStringContainsString('<dialog id="filter-sheet" data-filter-sheet aria-labelledby="filter-sheet-title"', $html);
        $this->assertStringContainsString('data-sheet-body', $html);
        $this->assertStringContainsString('aria-label="Close filters"', $html);
        $this->assertStringContainsString('form="filter-form"', $html);
        $this->assertStringContainsString('Show results', $html);
        $this->assertStringContainsString('· 1', $html);
        $this->assertStringContainsString('<aside id="filters"', $html);
    }

    // ---- Toolbar, chips ----

    public function test_sort_links_mark_the_current_one(): void
    {
        $this->filterableCatalog();

        $html = $this->get('/en/solutions?sort=name')->assertOk()->getContent();

        $this->assertStringContainsString('aria-label="Sort"', $html);
        $this->assertMatchesRegularExpression('~<a href="[^"]*sort=name#results"\s+aria-current="true"~', $html);
        $this->assertMatchesRegularExpression('~<a href="[^"]*/en/solutions\?[^"]*#results"\s+class="[^"]*text-muted~', $html);
    }

    public function test_active_chips_remove_one_value_and_reset_goes_to_the_bare_url(): void
    {
        $this->filterableCatalog();

        $html = $this->get('/en/solutions?deployment[]=cloud&deployment[]=hybrid')->assertOk()->getContent();

        $this->assertStringContainsString('aria-label="Remove filter: Cloud"', $html);
        $this->assertStringContainsString('aria-label="Remove filter: Hybrid"', $html);
        $this->assertMatchesRegularExpression('~href="[^"]*deployment%5B0%5D=hybrid#results"\s+aria-label="Remove filter: Cloud"~', $html);
        $this->assertStringContainsString('<a href="'.url('/en/solutions').'" class="inline-flex min-h-12 items-center px-2', $html);
        $this->assertStringContainsString('Reset filters', $html);
    }

    public function test_no_chips_without_active_filters(): void
    {
        $this->filterableCatalog();

        $this->get('/en/solutions')->assertOk()->assertDontSee('aria-label="Active filters"', false);
    }

    public function test_unknown_filter_value_makes_no_chip(): void
    {
        $this->filterableCatalog();

        $this->get('/en/solutions?deployment=moon')->assertOk()->assertDontSee('Remove filter', false);
    }

    // ---- Empty states and help band ----

    public function test_filter_empty_state_has_both_actions_and_no_help_band(): void
    {
        $this->filterableCatalog();

        $html = $this->get('/en/solutions?deployment=on_premise')->assertOk()->getContent();

        $this->assertStringContainsString('Nothing matches these filters', $html);
        $this->assertStringContainsString('Reset filters', $html);
        $this->assertStringContainsString('Ask us to find software', $html);
        $this->assertStringContainsString('source=catalog_empty', $html);
        $this->assertStringNotContainsString('source=catalog_help', $html);
        $this->assertStringNotContainsString('Can&#039;t choose?', $html);
        $this->assertStringContainsString('data-hide-mobile-cta', $html);
        // The chip stays above the empty state.
        $this->assertLessThan(strpos($html, 'Nothing matches'), strpos($html, 'Remove filter'));
    }

    public function test_category_empty_state_links_back_to_all_solutions(): void
    {
        Category::factory()->create(['slug' => 'empty']);

        $html = $this->get('/en/solutions/empty')->assertOk()->getContent();

        $this->assertStringContainsString('We are still adding solutions here', $html);
        $this->assertStringContainsString('All solutions', $html);
        $this->assertStringContainsString('source=catalog_empty', $html);
        $this->assertStringNotContainsString('source=catalog_help', $html);
    }

    public function test_empty_catalog_has_only_the_primary_action(): void
    {
        $html = $this->get('/en/solutions')->assertOk()->getContent();

        $this->assertStringContainsString('We are still adding solutions here', $html);
        $this->assertStringContainsString('Ask us to find software', $html);
        $this->assertStringNotContainsString('All solutions', $html);
        $this->assertStringNotContainsString('<ul class="mt-4 grid', $html);
    }

    public function test_help_band_renders_with_results_and_is_the_consultation_link(): void
    {
        $this->product('a');

        $html = $this->get('/en/solutions')->assertOk()->getContent();

        $this->assertStringContainsString('Can&#039;t choose?', $html);
        $this->assertStringContainsString('type=consultation&amp;source=catalog_help', $html);
        $this->assertMatchesRegularExpression('~data-hide-mobile-cta[^>]*>\s*<a href="[^"]*source=catalog_help~', $html);
    }

    // ---- Pagination ----

    public function test_pagination_renders_current_page_and_links_and_keeps_filters(): void
    {
        Product::factory()->count(13)->create(['deployment' => [Deployment::Cloud]]);
        $this->product('other', ['deployment' => [Deployment::Hybrid]]);

        $html = $this->get('/en/solutions?deployment=cloud&sort=name')->assertOk()->getContent();

        $this->assertStringContainsString('aria-label="Pagination"', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('1 / 2', $html);
        $this->assertMatchesRegularExpression('~<a href="[^"]*deployment%5B0%5D=cloud[^"]*sort=name[^"]*page=2#results" rel="next"~', $html);
        $this->assertStringContainsString('aria-disabled="true"', $html);
    }

    public function test_pagination_is_absent_for_one_page(): void
    {
        $this->product('a');

        $this->get('/en/solutions')->assertOk()->assertDontSee('aria-label="Pagination"', false);
    }

    // ---- Head ----

    public function test_filtered_page_outputs_noindex_and_the_base_canonical(): void
    {
        $this->filterableCatalog();

        $html = $this->get('/en/solutions?deployment=cloud')->assertOk()->getContent();

        $this->assertStringContainsString('<meta name="robots" content="noindex,follow">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/en/solutions').'">', $html);
    }

    public function test_plain_page_has_a_canonical_and_no_robots_tag(): void
    {
        $this->filterableCatalog();

        $html = $this->get('/en/solutions')->assertOk()->getContent();

        $this->assertStringNotContainsString('name="robots"', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/en/solutions').'">', $html);
    }

    public function test_second_page_has_a_self_canonical_and_stays_indexable(): void
    {
        Product::factory()->count(13)->create();

        $html = $this->get('/en/solutions?page=2')->assertOk()->getContent();

        $this->assertStringNotContainsString('name="robots"', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/en/solutions').'?page=2">', $html);
    }

    public function test_category_page_canonical_points_at_the_category(): void
    {
        $category = Category::factory()->create(['slug' => 'pos']);
        $this->product('a', ['category_id' => $category->id]);

        $this->get('/en/solutions/pos?sort=price')->assertSee('<link rel="canonical" href="'.url('/en/solutions/pos').'">', false);
    }

    public function test_page_title_and_description_come_from_the_current_locale(): void
    {
        $this->get('/ru/solutions')->assertOk()
            ->assertSee('<title>Решения | RSG SOFT</title>', false)
            ->assertSee('<meta name="description" content="ПО для бизнеса от кассы до ERP', false);
    }

    // ---- Industry chip label and data safety ----

    public function test_industry_chip_uses_the_translated_name(): void
    {
        $retail = Industry::factory()->create(['slug' => 'retail', 'name' => ['en' => 'Retail shops']]);
        $horeca = Industry::factory()->create(['slug' => 'horeca']);
        $this->product('a')->industries()->attach($retail);
        $this->product('b')->industries()->attach($horeca);
        app(CatalogCache::class)->invalidate();

        $this->get('/en/solutions?industry=retail')->assertOk()->assertSee('Remove filter: Retail shops');
    }

    public function test_list_renders_the_same_in_every_locale_without_untranslated_keys(): void
    {
        $this->filterableCatalog();

        foreach (['uz', 'ru', 'en'] as $locale) {
            $html = $this->get("/{$locale}/solutions?deployment=cloud")->assertOk()->getContent();

            $this->assertDoesNotMatchRegularExpression('~\bcatalog\.[a-z_]+\.[a-z_]+\b~', $html, "untranslated key in {$locale}");
        }
    }

    public function test_catalog_lang_files_have_the_same_keys_in_all_locales(): void
    {
        $keys = fn (string $locale): array => array_keys(Arr::dot(require lang_path("{$locale}/catalog.php")));

        $this->assertSame($keys('en'), $keys('ru'));
        $this->assertSame($keys('en'), $keys('uz'));
    }
}
