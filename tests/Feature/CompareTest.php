<?php

namespace Tests\Feature;

use App\Enums\FeatureValue;
use App\Enums\LeadType;
use App\Enums\Locale;
use App\Enums\PricePeriod;
use App\Enums\SalesModel;
use App\Models\Category;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Models\HardwareType;
use App\Models\Integration;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\ComparePage;
use App\Support\CompareSlugs;
use App\Support\LeadLink;
use App\Support\LocaleUrls;
use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Compare page data (catalog spec §7, §9.4). The markup is pinned when frontend-blade builds the view; here only the
 * view model and what any view must keep out of, or put in, the page head and body.
 */
class CompareTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $slug, array $attributes = []): Product
    {
        return Product::factory()->create(['slug' => $slug, 'name' => 'Name of '.$slug, ...$attributes]);
    }

    private function open(string $list = '', string $locale = 'en'): TestResponse
    {
        return $this->get('/'.$locale.'/compare'.($list === '' ? '' : '?p='.$list));
    }

    private function page(string $list = '', string $locale = 'en'): ComparePage
    {
        return $this->open($list, $locale)->assertOk()->viewData('page');
    }

    /**
     * @return list<string>
     */
    private function shownSlugs(ComparePage $page): array
    {
        return array_column($page->columns, 'slug');
    }

    /**
     * @return array<string, mixed>
     */
    private function overviewRow(ComparePage $page, string $key): array
    {
        return collect($page->overview)->firstWhere('key', $key);
    }

    private function feature(?FeatureGroup $group = null, array $attributes = []): Feature
    {
        return Feature::factory()->create(['feature_group_id' => ($group ?? FeatureGroup::factory()->create())->id, ...$attributes]);
    }

    private function setValue(Product $product, Feature $feature, FeatureValue $value, ?array $note = null): void
    {
        $product->features()->attach($feature->id, ['value' => $value, 'note' => $note]);
    }

    private function queriesOf(string $list): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->open($list)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_route_keeps_its_name_and_url(): void
    {
        $this->assertSame(url('/en/compare'), route('compare', ['locale' => 'en']));
    }

    public function test_no_list_gives_the_empty_state_data(): void
    {
        $page = $this->page();

        $this->assertTrue($page->isEmpty());
        $this->assertSame(0, $page->count);
        $this->assertSame(3, $page->max);
        $this->assertSame([], $page->missing);
        $this->assertNull($page->missingMessage);
        $this->assertSame([], $page->overview);
        $this->assertFalse($page->hasFeatures);
        $this->assertSame(route('solutions.index', ['locale' => 'en']), $page->browseUrl);
        $this->assertSame(LeadLink::to(LeadType::Consultation, 'compare_help'), $page->helpLeadUrl);
        $this->assertStringContainsString('type=consultation', $page->helpLeadUrl);
        $this->assertStringContainsString('source=compare_help', $page->helpLeadUrl);
    }

    public function test_breadcrumbs_lead_to_the_list_and_end_on_the_page(): void
    {
        $page = $this->page();

        $this->assertSame(
            [url('/en'), url('/en/solutions'), null],
            array_column($page->breadcrumbs, 'url'),
        );
        $this->assertSame(__('catalog.compare.title', [], 'en'), $page->breadcrumbs[2]['label']);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function productCounts(): array
    {
        return ['one' => [1], 'two' => [2], 'three' => [3]];
    }

    #[DataProvider('productCounts')]
    public function test_shows_one_to_three_products(int $count): void
    {
        $slugs = array_slice(['a', 'b', 'c'], 0, $count);
        array_map($this->product(...), $slugs);

        $page = $this->page(implode(',', $slugs));

        $this->assertSame($slugs, $this->shownSlugs($page));
        $this->assertSame($count, $page->count);
        $this->assertSame([], $page->missing);
        $this->assertCount(8, $page->overview);

        foreach ($page->overview as $row) {
            $this->assertCount($count, $row['cells']);
        }

        $this->assertSame($count < 3 ? url('/en/solutions') : null, $page->addUrl);
    }

    public function test_a_fourth_slug_is_ignored_and_not_missing(): void
    {
        array_map($this->product(...), ['a', 'b', 'c', 'd']);

        $page = $this->page('a,b,c,d');

        $this->assertSame(['a', 'b', 'c'], $this->shownSlugs($page));
        $this->assertSame([], $page->missing);

        // An unknown fourth is ignored just the same.
        $this->assertSame([], $this->page('a,b,c,nope')->missing);
    }

    public function test_duplicates_are_dropped_and_spaces_trimmed(): void
    {
        array_map($this->product(...), ['a', 'b', 'c']);

        $this->assertSame(['a', 'b', 'c'], $this->shownSlugs($this->page('a,a,%20b%20,,a,c')));
    }

    public function test_url_order_is_kept(): void
    {
        $this->product('a', ['sort_order' => 1]);
        $this->product('b', ['sort_order' => 2]);
        $this->product('c', ['sort_order' => 3]);

        $this->assertSame(['c', 'a', 'b'], $this->shownSlugs($this->page('c,a,b')));
    }

    public function test_an_array_p_is_absent(): void
    {
        $this->product('secret-slug');

        $response = $this->get('/en/compare?p[]=secret-slug')->assertOk();
        $page = $response->viewData('page');

        $this->assertTrue($page->isEmpty());
        $this->assertSame([], $page->missing);
        $response->assertDontSee('secret-slug', false);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function junkValues(): array
    {
        return [
            'script' => ['%3Cscript%3Ealert(1)%3C/script%3E', 'alert(1)'],
            'quote' => ['x%22onmouseover%3D%22junk', 'onmouseover'],
            'uppercase' => ['JUNKVALUE', 'JUNKVALUE'],
            'underscore' => ['junk_value', 'junk_value'],
            'path' => ['..%2F..%2Fjunkpath', 'junkpath'],
            'double hyphen' => ['junk--value', 'junk--value'],
            'leading hyphen' => ['-junkvalue', '-junkvalue'],
            'newline inside' => ['junkvalue%0Aother', 'junkvalue'],
            'bad utf-8' => ['junkvalue%FF', 'junkvalue'],
            'too long' => [str_repeat('junkvalue', 40), 'junkvalue'],
        ];
    }

    #[DataProvider('junkValues')]
    public function test_a_junk_value_is_dropped_and_not_reflected(string $value, string $needle): void
    {
        $this->product('a');

        $response = $this->open($value.',a')->assertOk();
        $page = $response->viewData('page');

        $this->assertSame(['a'], $this->shownSlugs($page));
        $this->assertSame([], $page->missing);
        $this->assertNull($page->missingMessage);
        $this->assertStringNotContainsString($needle, $response->getContent());
        $this->assertSame(url('/ru/compare').'?p=a', LocaleUrls::forLanguageSwitcher()['ru']);
    }

    public function test_only_junk_is_the_empty_state_with_no_message(): void
    {
        $page = $this->page('JUNK,%3Cb%3E,,,');

        $this->assertTrue($page->isEmpty());
        $this->assertSame([], $page->missing);
        $this->assertNull($page->missingMessage);
    }

    public function test_junk_does_not_take_one_of_the_three_places(): void
    {
        array_map($this->product(...), ['a', 'b', 'c']);

        $this->assertSame(['a', 'b', 'c'], $this->shownSlugs($this->page('JUNK,a,b,c')));
    }

    public function test_a_slug_with_a_trailing_newline_is_not_a_slug(): void
    {
        // TrimStrings would hide this over HTTP.
        $this->assertSame([], CompareSlugs::parse("a\nb"));
        $this->assertSame(['a'], CompareSlugs::parse("a\n"));
        $this->assertSame([], CompareSlugs::parse(['a']));
        $this->assertSame([], CompareSlugs::parse(null));
    }

    /**
     * Each case makes a product called "ghost" that must not be public.
     *
     * @return array<string, array{\Closure(): Product}>
     */
    public static function hiddenProducts(): array
    {
        $ghost = ['slug' => 'ghost', 'name' => 'Ghost product', 'tagline' => ['en' => 'Ghost tagline']];

        return [
            'draft' => [fn () => Product::factory()->draft()->create($ghost)],
            'archived' => [fn () => Product::factory()->archived()->create($ghost)],
            'future publish date' => [fn () => Product::factory()->scheduled()->create($ghost)],
            'inactive vendor' => [fn () => Product::factory()->create([...$ghost, 'vendor_id' => Vendor::factory()->inactive()])],
            'inactive category' => [fn () => Product::factory()->create([...$ghost, 'category_id' => Category::factory()->inactive()])],
            'inactive parent category' => [fn () => Product::factory()->create([
                ...$ghost,
                'category_id' => Category::factory()->childOf(Category::factory()->inactive()->create()),
            ])],
            'soft deleted' => [function () use ($ghost) {
                $product = Product::factory()->create($ghost);
                $product->delete();

                return $product;
            }],
        ];
    }

    #[DataProvider('hiddenProducts')]
    public function test_a_hidden_product_is_dropped_and_looks_like_an_unknown_slug(\Closure $create): void
    {
        $this->product('a');

        $unknownResponse = $this->open('a,ghost')->assertOk();
        $unknown = $unknownResponse->viewData('page');
        $unknownQueries = $this->queriesOf('a,ghost');

        $create();

        $hiddenResponse = $this->open('a,ghost')->assertOk();
        $hidden = $hiddenResponse->viewData('page');

        $this->assertSame(['a'], $this->shownSlugs($hidden));
        $this->assertSame(['ghost'], $hidden->missing);
        $this->assertEquals($unknown, $hidden);
        $this->assertSame($unknownResponse->getContent(), $hiddenResponse->getContent());
        $this->assertSame($unknownQueries, $this->queriesOf('a,ghost'));
        $hiddenResponse->assertDontSee('Ghost');
    }

    public function test_only_dropped_slugs_keep_the_message_on_the_empty_state(): void
    {
        $page = $this->page('gone-one,gone-two');

        $this->assertTrue($page->isEmpty());
        $this->assertSame(['gone-one', 'gone-two'], $page->missing);
        $this->assertSame('2 products are no longer available', $page->missingMessage);
    }

    public function test_missing_message_uses_the_three_russian_forms(): void
    {
        $this->assertSame('1 продукт недоступен', trans_choice('catalog.compare.missing', 1, [], 'ru'));
        $this->assertSame('2 продукта недоступны', trans_choice('catalog.compare.missing', 2, [], 'ru'));
        $this->assertSame('5 продуктов недоступны', trans_choice('catalog.compare.missing', 5, [], 'ru'));
        $this->assertSame('1 продукт недоступен', $this->page('gone', 'ru')->missingMessage);
        $this->assertSame('3 продукта недоступны', $this->page('x,y,z', 'ru')->missingMessage);
    }

    public function test_a_missing_pivot_is_unknown_and_never_no(): void
    {
        $withRow = $this->product('with-row');
        $this->product('without-row');
        $this->setValue($withRow, $this->feature(), FeatureValue::No);

        $page = $this->page('with-row,without-row');
        [$noCell, $unknownCell] = $page->featureGroups[0]['rows'][0]['cells'];

        $this->assertSame(FeatureValue::No, $noCell['value']);
        $this->assertNull($unknownCell['value']);
        $this->assertNull($unknownCell['note']);
    }

    public function test_cells_carry_value_and_note_in_column_order(): void
    {
        $a = $this->product('a');
        $b = $this->product('b');
        $feature = $this->feature();
        $this->setValue($a, $feature, FeatureValue::Addon, ['en' => 'Paid module', 'ru' => 'Платный модуль']);
        $this->setValue($b, $feature, FeatureValue::Partial);

        $this->assertSame(
            [
                ['value' => FeatureValue::Partial, 'note' => null],
                ['value' => FeatureValue::Addon, 'note' => 'Paid module'],
            ],
            $this->page('b,a')->featureGroups[0]['rows'][0]['cells'],
        );
    }

    public function test_every_feature_value_reaches_the_row(): void
    {
        $a = $this->product('a');
        $group = FeatureGroup::factory()->create();

        foreach (FeatureValue::cases() as $value) {
            $this->setValue($a, $this->feature($group), $value);
        }

        $rows = $this->page('a')->featureGroups[0]['rows'];

        $this->assertEqualsCanonicalizing(
            FeatureValue::cases(),
            array_map(fn (array $row): FeatureValue => $row['cells'][0]['value'], $rows),
        );
    }

    public function test_all_unknown_row_is_hidden_and_a_row_with_one_unknown_stays(): void
    {
        $a = $this->product('a');
        $this->product('b');
        $other = $this->product('other');
        $group = FeatureGroup::factory()->create();
        $shown = $this->feature($group, ['name' => ['en' => 'Shown feature']]);
        $hidden = $this->feature($group, ['name' => ['en' => 'Hidden feature']]);
        $this->feature($group, ['name' => ['en' => 'Unused feature']]);
        $this->setValue($a, $shown, FeatureValue::Yes);
        $this->setValue($other, $hidden, FeatureValue::Yes);

        $response = $this->open('a,b');
        $rows = $response->viewData('page')->featureGroups[0]['rows'];

        $this->assertSame(['Shown feature'], array_column($rows, 'name'));
        $response->assertDontSee('Hidden feature')->assertDontSee('Unused feature');
    }

    public function test_a_row_where_every_product_says_no_stays(): void
    {
        $a = $this->product('a');
        $this->setValue($a, $this->feature(), FeatureValue::No);

        $this->assertCount(1, $this->page('a')->featureGroups[0]['rows']);
    }

    public function test_a_group_with_no_rows_is_hidden(): void
    {
        $a = $this->product('a');
        $other = $this->product('other');
        $kept = FeatureGroup::factory()->create(['name' => ['en' => 'Kept group']]);
        $empty = FeatureGroup::factory()->create(['name' => ['en' => 'Empty group']]);
        $this->setValue($a, $this->feature($kept), FeatureValue::Yes);
        $this->setValue($other, $this->feature($empty), FeatureValue::Yes);

        $response = $this->open('a');

        $this->assertSame(['Kept group'], array_column($response->viewData('page')->featureGroups, 'name'));
        $response->assertDontSee('Empty group');
    }

    public function test_groups_and_rows_follow_sort_order(): void
    {
        $a = $this->product('a');
        $b = $this->product('b');
        $second = FeatureGroup::factory()->create(['name' => ['en' => 'Second'], 'sort_order' => 20]);
        $first = FeatureGroup::factory()->create(['name' => ['en' => 'First'], 'sort_order' => 10]);
        $this->setValue($a, $this->feature($second, ['name' => ['en' => 'Row 3'], 'sort_order' => 1]), FeatureValue::Yes);
        $this->setValue($b, $this->feature($first, ['name' => ['en' => 'Row 2'], 'sort_order' => 2]), FeatureValue::Yes);
        $this->setValue($a, $this->feature($first, ['name' => ['en' => 'Row 1'], 'sort_order' => 1]), FeatureValue::Yes);

        $groups = $this->page('a,b')->featureGroups;

        $this->assertSame(['First', 'Second'], array_column($groups, 'name'));
        $this->assertSame(['Row 1', 'Row 2'], array_column($groups[0]['rows'], 'name'));
    }

    public function test_no_feature_data_keeps_the_overview_and_has_no_groups(): void
    {
        $this->product('a');

        $page = $this->page('a');

        $this->assertFalse($page->hasFeatures);
        $this->assertSame([], $page->featureGroups);
        $this->assertCount(8, $page->overview);
        $this->open('a')->assertSee(__('catalog.compare.no_features', [], 'en'));
    }

    public function test_overview_rows_come_in_spec_order(): void
    {
        $this->product('a');

        $this->assertSame(
            ['vendor', 'price', 'deployment', 'platforms', 'business_size', 'languages', 'integrations', 'hardware'],
            array_column($this->page('a')->overview, 'key'),
        );
    }

    public function test_overview_cells_are_joined_and_unknown_is_null(): void
    {
        $vendor = Vendor::factory()->create(['name' => 'Acme']);
        $full = $this->product('full', [
            'vendor_id' => $vendor->id,
            'deployment' => ['cloud', 'hybrid'],
            'platforms' => ['web', 'android'],
            'business_sizes' => ['small'],
            'ui_languages' => ['uz', 'ru'],
        ]);
        $full->integrations()->attach([
            Integration::factory()->create(['name' => 'Zeta'])->id,
            Integration::factory()->create(['name' => 'Alpha'])->id,
        ]);
        $full->hardwareTypes()->attach(HardwareType::factory()->create(['name' => ['en' => 'Scanner']])->id);
        $this->product('blank', ['deployment' => [], 'platforms' => null, 'business_sizes' => [], 'ui_languages' => null]);

        $page = $this->page('full,blank');

        $this->assertSame('Acme', $this->overviewRow($page, 'vendor')['cells'][0]);
        $this->assertSame(['Cloud, Hybrid', null], $this->overviewRow($page, 'deployment')['cells']);
        $this->assertSame(['Web, Android', null], $this->overviewRow($page, 'platforms')['cells']);
        $this->assertSame([__('enums.business_size.small'), null], $this->overviewRow($page, 'business_size')['cells']);
        $this->assertSame(['UZ, RU', null], $this->overviewRow($page, 'languages')['cells']);
        $this->assertSame(['Alpha, Zeta', null], $this->overviewRow($page, 'integrations')['cells']);
        $this->assertSame(['Scanner', null], $this->overviewRow($page, 'hardware')['cells']);
    }

    public function test_overview_labels_are_translated(): void
    {
        $this->product('a');

        foreach (Locale::cases() as $locale) {
            $row = $this->overviewRow($this->page('a', $locale->value), 'platforms');

            $this->assertSame(__('catalog.compare.platforms', [], $locale->value), $row['label']);
            $this->assertNotSame('catalog.compare.platforms', $row['label']);
        }
    }

    public function test_price_cell_shows_the_product_price_text(): void
    {
        Product::factory()->fromPrice('1200000', period: PricePeriod::Month)->create(['slug' => 'priced']);
        $this->product('asked');

        [$priced, $asked] = $this->overviewRow($this->page('priced,asked'), 'price')['cells'];

        $this->assertStringContainsString("1\u{00A0}200\u{00A0}000", $priced['priceText']);
        $this->assertFalse($priced['comingSoon']);
        $this->assertNull($priced['leadUrl']);
        $this->assertSame(__('price.on_request', [], 'en'), $asked['priceText']);
        $this->assertNull($asked['leadUrl']);
    }

    public function test_hidden_price_on_active_links_to_a_price_request(): void
    {
        Product::factory()->priceHidden()->create(['slug' => 'hidden']);

        $cell = $this->overviewRow($this->page('hidden'), 'price')['cells'][0];

        $this->assertNull($cell['priceText']);
        $this->assertFalse($cell['comingSoon']);
        $this->assertSame(
            route('contact', ['locale' => 'en', 'type' => 'price', 'source' => 'compare_column', 'product' => 'hidden']),
            $cell['leadUrl'],
        );
    }

    public function test_coming_soon_has_the_pill_flag_and_no_price_whatever_its_fields_hold(): void
    {
        Product::factory()->comingSoon()->fromPrice('987654')->create(['slug' => 'soon']);
        Product::find(Product::where('slug', 'soon')->value('id'))->editions()->create([
            'name' => 'Plan', 'slug' => 'plan', 'license_type' => 'subscription', 'price_display' => 'exact', 'price' => '555444',
        ]);

        $response = $this->open('soon');
        $cell = $this->overviewRow($response->viewData('page'), 'price')['cells'][0];

        $this->assertTrue($cell['comingSoon']);
        $this->assertNull($cell['priceText']);
        $this->assertNull($cell['leadUrl']);
        $this->assertStringNotContainsString("987\u{00A0}654", $response->getContent());
        $this->assertStringNotContainsString("555\u{00A0}444", $response->getContent());
    }

    public function test_licence_and_revenue_share_columns_look_the_same(): void
    {
        $this->product('resale', ['sales_model' => SalesModel::LicenseResale]);
        Product::factory()->revenueShare()->create(['slug' => 'shared']);

        [$resale, $shared] = array_column($this->page('resale,shared')->columns, 'action');

        foreach (['resale' => $resale, 'shared' => $shared] as $slug => $action) {
            $this->assertSame([
                'label' => __('ui.cta.request_demo', [], 'en'),
                'href' => route('contact', ['locale' => 'en', 'type' => 'demo', 'source' => 'compare_column', 'product' => $slug]),
                'external' => false,
            ], $action);
        }
    }

    public function test_referral_column_tries_through_go(): void
    {
        Product::factory()->referral()->create(['slug' => 'ref']);

        $this->assertSame([
            'label' => __('catalog.card.try', [], 'en'),
            'href' => url('/en/go/ref'),
            'external' => true,
        ], $this->page('ref')->columns[0]['action']);
    }

    /**
     * @return array<string, array{?string}>
     */
    public static function unsafeReferralUrls(): array
    {
        return ['none' => [null], 'not http' => ['javascript:alert(1)']];
    }

    #[DataProvider('unsafeReferralUrls')]
    public function test_referral_without_a_valid_url_follows_the_product_page(?string $url): void
    {
        Product::factory()->referral()->create(['slug' => 'ref', 'referral_url' => $url]);

        $action = $this->page('ref')->columns[0]['action'];

        $this->assertSame([
            'label' => __('ui.cta.consultation', [], 'en'),
            'href' => route('contact', ['locale' => 'en', 'type' => 'consultation', 'source' => 'compare_column', 'product' => 'ref']),
            'external' => false,
        ], $action);
        $this->assertStringContainsString($action['label'], $this->get('/en/products/ref')->assertOk()->getContent());
    }

    /**
     * @return array<string, array{SalesModel, ?string}>
     */
    public static function salesModels(): array
    {
        return [
            'licence' => [SalesModel::LicenseResale, null],
            'revenue share' => [SalesModel::RevenueShare, null],
            'referral' => [SalesModel::Referral, 'https://example.com/ref'],
        ];
    }

    #[DataProvider('salesModels')]
    public function test_coming_soon_column_asks_about_the_product(SalesModel $model, ?string $url): void
    {
        Product::factory()->comingSoon()->create(['slug' => 'soon', 'sales_model' => $model, 'referral_url' => $url]);

        $this->assertSame([
            'label' => __('catalog.cta.ask_product', [], 'en'),
            'href' => route('contact', ['locale' => 'en', 'type' => 'consultation', 'source' => 'compare_column', 'product' => 'soon']),
            'external' => false,
        ], $this->page('soon')->columns[0]['action']);
    }

    public function test_columns_link_to_the_product_and_label_the_remove_link(): void
    {
        $this->product('a');

        $column = $this->page('a')->columns[0];

        $this->assertSame('Name of a', $column['name']);
        $this->assertSame(url('/en/products/a'), $column['url']);
        $this->assertSame('Remove Name of a from compare', $column['removeLabel']);
    }

    public function test_remove_urls_leave_out_only_that_slug(): void
    {
        array_map($this->product(...), ['a', 'b', 'c']);

        $this->assertSame(
            [url('/en/compare').'?p=b,c', url('/en/compare').'?p=a,c', url('/en/compare').'?p=a,b'],
            array_column($this->page('a,b,c')->columns, 'removeUrl'),
        );
    }

    public function test_removing_the_last_product_gives_the_bare_page(): void
    {
        $this->product('a');

        $this->assertSame(url('/en/compare'), $this->page('a')->columns[0]['removeUrl']);
    }

    public function test_remove_urls_leave_out_dropped_slugs_and_keep_the_locale(): void
    {
        array_map($this->product(...), ['a', 'b']);

        $columns = $this->page('a,gone,b', 'ru')->columns;

        $this->assertSame(url('/ru/compare').'?p=b', $columns[0]['removeUrl']);
        $this->assertSame(url('/ru/compare').'?p=a', $columns[1]['removeUrl']);
    }

    public function test_clear_goes_to_the_bare_page(): void
    {
        $this->assertSame(url('/uz/compare'), $this->page('', 'uz')->clearUrl);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pageStates(): array
    {
        return ['empty' => [''], 'filled' => ['a'], 'with a dropped slug' => ['a,gone'], 'only dropped' => ['gone']];
    }

    #[DataProvider('pageStates')]
    public function test_every_state_is_noindex_with_a_clean_canonical(string $list): void
    {
        $this->product('a');

        $response = $this->open($list)->assertOk();

        $response->assertSee('<meta name="robots" content="noindex,follow">', false);
        $response->assertSee('<link rel="canonical" href="'.url('/en/compare').'">', false);
    }

    public function test_switcher_keeps_the_list_and_hreflang_stays_clean(): void
    {
        array_map($this->product(...), ['a', 'b']);

        $response = $this->open('a,b');

        $this->assertStringEndsWith('/ru/compare?p=a%2Cb', LocaleUrls::forLanguageSwitcher()['ru']);
        $this->assertSame(url('/ru/compare'), LocaleUrls::forCurrentRoute()['ru']);

        foreach (Locale::values() as $locale) {
            $response->assertSee('hreflang="'.$locale.'" href="'.url('/'.$locale.'/compare').'"', false);
        }
    }

    public function test_switcher_drops_an_array_p_and_keeps_other_keys(): void
    {
        $this->get('/en/compare?p[]=a&source=x')->assertOk();

        $this->assertSame(url('/ru/compare').'?source=x', LocaleUrls::forLanguageSwitcher()['ru']);
    }

    public function test_query_count_does_not_depend_on_products_or_features(): void
    {
        $group = FeatureGroup::factory()->create();
        $slugs = ['a', 'b', 'c'];
        $features = Feature::factory()->count(12)->create(['feature_group_id' => $group->id]);

        foreach ($slugs as $index => $slug) {
            $product = $this->product($slug);
            $product->integrations()->attach(Integration::factory()->create()->id);
            $product->hardwareTypes()->attach(HardwareType::factory()->create()->id);
            $this->setValue($product, $features[$index], FeatureValue::Yes);
        }

        $this->open('a'); // warms the layout

        $one = $this->queriesOf('a');
        $this->assertSame($one, $this->queriesOf('a,b'));
        $this->assertSame($one, $this->queriesOf('a,b,c'));

        foreach ($features as $feature) {
            foreach (Product::whereIn('slug', $slugs)->get() as $product) {
                $product->features()->syncWithoutDetaching([$feature->id => ['value' => FeatureValue::Partial]]);
            }
        }

        $this->assertSame($one, $this->queriesOf('a,b,c'));
    }

    public function test_html_has_no_commercial_data(): void
    {
        Product::factory()->referral('https://secret.example/ref/123')->create([
            'slug' => 'ref',
            'revenue_share_percent' => '37.50',
            'commercial_notes' => 'Top secret margin',
        ]);
        Product::factory()->revenueShare('41.25')->create(['slug' => 'shared', 'commercial_notes' => 'Another secret']);
        Product::factory()->comingSoon()->referral('https://secret.example/ref/456')->create(['slug' => 'soon']);

        $html = $this->open('ref,shared,soon')->assertOk()->getContent();

        foreach (['secret.example', 'referral_url', 'revenue_share', '37.50', '41.25', 'commercial_notes', 'secret margin', 'Another secret', 'sales_model'] as $needle) {
            $this->assertStringNotContainsString($needle, $html);
        }

        foreach (SalesModel::cases() as $model) {
            $this->assertStringNotContainsString($model->label(), $html);
        }
    }

    public function test_no_model_reaches_the_view(): void
    {
        $a = Product::factory()->referral()->create(['slug' => 'a']);
        $this->setValue($a, $this->feature(), FeatureValue::Addon, ['en' => 'Note']);

        $found = [];

        $walk = function (mixed $value) use (&$walk, &$found): void {
            if ($value instanceof Model) {
                $found[] = $value::class;
            } elseif (is_array($value)) {
                array_map($walk, $value);
            }
        };

        $walk(get_object_vars($this->page('a')));

        $this->assertSame([], $found);
    }

    public function test_demo_seeder_shows_all_five_states_and_stays_labelled(): void
    {
        $this->seed(DemoCatalogSeeder::class);
        $this->seed(DemoCatalogSeeder::class);

        $page = $this->page('demo-pos-lite,demo-retail-erp,demo-warehouse');
        $values = collect($page->featureGroups)
            ->flatMap(fn (array $group): array => $group['rows'])
            ->flatMap(fn (array $row): array => array_column($row['cells'], 'value'));

        foreach (FeatureValue::cases() as $value) {
            $this->assertContains($value, $values);
        }

        $this->assertContains(null, $values);
        $this->assertCount(2, $page->featureGroups);

        Feature::all()->each(fn (Feature $feature) => $this->assertStringStartsWith('[DEMO]', $feature->name));

        collect($page->featureGroups)
            ->flatMap(fn (array $group): array => $group['rows'])
            ->flatMap(fn (array $row): array => array_filter(array_column($row['cells'], 'note')))
            ->each(fn (string $note) => $this->assertStringStartsWith('[DEMO]', $note));
    }
}
