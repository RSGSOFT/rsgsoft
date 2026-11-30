<?php

namespace Tests\Feature;

use App\Enums\BusinessSize;
use App\Enums\Currency;
use App\Enums\Deployment;
use App\Enums\Platform;
use App\Enums\PricePeriod;
use App\Models\Category;
use App\Models\Edition;
use App\Models\Industry;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Vendor;
use App\Services\CatalogCache;
use App\Services\ProductCard;
use App\Services\SiteContacts;
use App\Services\SolutionFilters;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SolutionsPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<string>
     */
    private function slugs(string $url): array
    {
        return $this->get($url)->assertOk()->viewData('products')->pluck('slug')->all();
    }

    private function product(string $slug, array $attributes = []): Product
    {
        return Product::factory()->create(['slug' => $slug, 'name' => $slug, ...$attributes]);
    }

    // ---- Routes ----

    public function test_list_renders_in_every_locale(): void
    {
        $this->product('alpha');

        foreach (['uz', 'ru', 'en'] as $locale) {
            $this->get("/{$locale}/solutions")->assertOk()->assertViewIs('pages.solutions.index')->assertSee('alpha');
        }
    }

    public function test_category_page_lists_only_its_products(): void
    {
        $pos = Category::factory()->create(['slug' => 'pos']);
        $this->product('in-pos', ['category_id' => $pos->id]);
        $this->product('elsewhere');

        $response = $this->get('/en/solutions/pos')->assertOk();

        $response->assertViewHas('category', fn (Category $category): bool => $category->is($pos));
        $this->assertSame(['in-pos'], $response->viewData('products')->pluck('slug')->all());
    }

    public function test_parent_category_includes_its_children(): void
    {
        $parent = Category::factory()->create(['slug' => 'retail-software']);
        $child = Category::factory()->childOf($parent)->create(['slug' => 'pos']);
        $inactiveChild = Category::factory()->childOf($parent)->inactive()->create();

        $this->product('direct', ['category_id' => $parent->id, 'sort_order' => 1]);
        $this->product('nested', ['category_id' => $child->id, 'sort_order' => 2]);
        $this->product('hidden', ['category_id' => $inactiveChild->id]);

        $this->assertSame(['direct', 'nested'], $this->slugs('/en/solutions/retail-software'));
    }

    public function test_inactive_unknown_or_orphaned_category_is_not_found(): void
    {
        $inactive = Category::factory()->inactive()->create(['slug' => 'off']);
        Category::factory()->childOf($inactive)->create(['slug' => 'child-of-off']);

        $this->get('/en/solutions/off')->assertNotFound();
        $this->get('/en/solutions/child-of-off')->assertNotFound();
        $this->get('/en/solutions/nope')->assertNotFound();
    }

    public function test_catalog_routes_resolve(): void
    {
        foreach (['/vendors', '/compare'] as $path) {
            $this->get('/en'.$path)->assertOk();
        }

        $this->assertStringEndsWith('/en/go/x', route('products.go', ['locale' => 'en', 'slug' => 'x']));
        $this->assertStringEndsWith('/en/products/x', route('products.show', ['locale' => 'en', 'slug' => 'x']));
        $this->assertStringEndsWith('/en/vendors/x', route('vendors.show', ['locale' => 'en', 'slug' => 'x']));
        $this->assertStringEndsWith('/en/vendors', route('vendors.index', ['locale' => 'en']));
        $this->assertStringEndsWith('/en/compare', route('compare', ['locale' => 'en']));
    }

    public function test_category_query_param_redirects_permanently_and_keeps_other_params(): void
    {
        Category::factory()->create(['slug' => 'pos']);

        $response = $this->get('/en/solutions?category=pos&deployment=cloud&sort=name');

        $response->assertStatus(301);
        $this->assertSame(url('/en/solutions/pos').'?deployment=cloud&sort=name', $response->headers->get('Location'));
    }

    public function test_unknown_or_inactive_category_param_is_ignored(): void
    {
        Category::factory()->inactive()->create(['slug' => 'off']);

        $this->get('/en/solutions?category=off')->assertOk();
        $this->get('/en/solutions?category=nope')->assertOk();
        $this->get('/en/solutions?category[a][b]=x')->assertOk();
    }

    // ---- Filters ----

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>, 2: array<string, mixed>}>
     */
    public static function jsonFilters(): array
    {
        return [
            'size' => ['size', ['business_sizes' => [BusinessSize::Small]], ['business_sizes' => [BusinessSize::Enterprise]]],
            'deployment' => ['deployment', ['deployment' => [Deployment::Cloud]], ['deployment' => [Deployment::Hybrid]]],
            'platform' => ['platform', ['platforms' => [Platform::Android]], ['platforms' => [Platform::Ios]]],
        ];
    }

    /**
     * @param  array<string, mixed>  $match
     * @param  array<string, mixed>  $other
     */
    #[DataProvider('jsonFilters')]
    public function test_json_filter_accepts_scalar_and_array_with_or_inside_the_group(string $param, array $match, array $other): void
    {
        $this->product('match', $match);
        $this->product('other', $other);

        $value = array_values($match)[0][0]->value;
        $otherValue = array_values($other)[0][0]->value;

        $this->assertSame(['match'], $this->slugs("/en/solutions?{$param}={$value}"));
        $this->assertSame(['match'], $this->slugs("/en/solutions?{$param}[]={$value}"));

        $both = $this->slugs("/en/solutions?{$param}[]={$value}&{$param}[]={$otherValue}");
        sort($both);
        $this->assertSame(['match', 'other'], $both);
    }

    public function test_industry_filter(): void
    {
        $retail = Industry::factory()->create(['slug' => 'retail']);
        $horeca = Industry::factory()->create(['slug' => 'horeca']);
        Industry::factory()->create(['slug' => 'pharmacy']);

        $this->product('shop', ['sort_order' => 1])->industries()->attach($retail);
        $this->product('cafe', ['sort_order' => 2])->industries()->attach($horeca);
        $this->product('none', ['sort_order' => 3]);

        $this->assertSame(['shop'], $this->slugs('/en/solutions?industry=retail'));
        $this->assertSame(['shop', 'cafe'], $this->slugs('/en/solutions?industry[]=retail&industry[]=horeca'));
        $this->assertSame([], $this->slugs('/en/solutions?industry=pharmacy'));
    }

    public function test_vendor_filter(): void
    {
        $alpha = Vendor::factory()->create(['slug' => 'alpha']);
        $beta = Vendor::factory()->create(['slug' => 'beta']);
        $this->product('a', ['vendor_id' => $alpha->id, 'sort_order' => 1]);
        $this->product('b', ['vendor_id' => $beta->id, 'sort_order' => 2]);
        $this->product('c', ['sort_order' => 3]);

        $this->assertSame(['a'], $this->slugs('/en/solutions?vendor=alpha'));
        $this->assertSame(['a', 'b'], $this->slugs('/en/solutions?vendor[]=beta&vendor[]=alpha'));
    }

    public function test_market_filter(): void
    {
        $this->product('local', ['vendor_id' => Vendor::factory()->local()->create()->id]);
        $this->product('global', ['vendor_id' => Vendor::factory()->global()->create()->id]);

        $this->assertSame(['local'], $this->slugs('/en/solutions?market=local'));
        $this->assertSame(['global'], $this->slugs('/en/solutions?market[]=global'));
    }

    public function test_priced_filter_keeps_only_active_products_with_a_valid_published_price(): void
    {
        $this->product('priced', ['price_display' => 'from_price', 'price_from' => '100']);
        $this->product('no-amount', ['price_display' => 'from_price', 'price_from' => null]);
        $this->product('zero', ['price_display' => 'from_price', 'price_from' => '0']);
        $this->product('on-request');
        Product::factory()->comingSoon()->fromPrice('500')->create(['slug' => 'soon']);

        $this->assertSame(['priced'], $this->slugs('/en/solutions?priced=1'));
        $this->assertCount(5, $this->slugs('/en/solutions?priced=0'));
    }

    public function test_filters_combine_with_and_between_groups(): void
    {
        $this->product('both', ['deployment' => [Deployment::Cloud], 'platforms' => [Platform::Web]]);
        $this->product('cloud-only', ['deployment' => [Deployment::Cloud], 'platforms' => [Platform::Ios]]);
        $this->product('web-only', ['deployment' => [Deployment::Hybrid], 'platforms' => [Platform::Web]]);

        $this->assertSame(['both'], $this->slugs('/en/solutions?deployment=cloud&platform=web'));
    }

    public function test_category_page_applies_filters_too(): void
    {
        $pos = Category::factory()->create(['slug' => 'pos']);
        $this->product('wanted', ['category_id' => $pos->id, 'deployment' => [Deployment::Cloud]]);
        $this->product('wrong-deployment', ['category_id' => $pos->id, 'deployment' => [Deployment::Hybrid]]);
        $this->product('wrong-category', ['deployment' => [Deployment::Cloud]]);

        $this->assertSame(['wanted'], $this->slugs('/en/solutions/pos?deployment=cloud'));
    }

    // ---- Invalid input ----

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidQueries(): array
    {
        return [
            'unknown enum' => ['deployment=moon'],
            'unknown slug' => ['industry=nope&vendor=nope'],
            'nested array' => ['size[a][b]=small&platform[x][]=web'],
            'array of arrays' => ['market[][]=local'],
            'unknown sort' => ['sort=random'],
            'unknown array sort' => ['sort[]=random'],
            'bad page' => ['page=abc'],
            'negative page' => ['page=-3'],
            'zero page' => ['page=0'],
            'huge page' => ['page=99999999999999999999999'],
            'max int page' => ['page=9223372036854775807'],
            'nested page' => ['page[a][b]=2'],
            'bad priced' => ['priced=yes'],
            'array priced with junk' => ['priced[a][b]=1'],
            'sql-like' => ["vendor=' or 1=1 --"],
            'null byte' => ['deployment=%00'],
            'very long' => ['industry=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa'],
        ];
    }

    #[DataProvider('invalidQueries')]
    public function test_invalid_input_is_ignored(string $query): void
    {
        $this->product('alpha');

        $response = $this->get('/en/solutions?'.$query)->assertOk();

        $this->assertSame(['alpha'], $response->viewData('products')->pluck('slug')->all());
        $this->assertSame([], $response->viewData('activeFilters'));
        $this->assertFalse($response->viewData('filters')->isCustomized());
        $this->assertNull($response->viewData('robots'));
    }

    public function test_inactive_vendor_slug_is_unknown(): void
    {
        Vendor::factory()->inactive()->create(['slug' => 'off']);
        $this->product('alpha');

        $this->get('/en/solutions?vendor=off')->assertOk()->assertViewHas('activeFilters', []);
    }

    // ---- Sort ----

    public function test_default_sort_is_active_then_featured_then_sort_order_then_name(): void
    {
        Product::factory()->comingSoon()->featured()->create(['slug' => 'soon', 'sort_order' => 0]);
        $this->product('plain', ['sort_order' => 1, 'name' => 'B']);
        $this->product('plain-first-by-name', ['sort_order' => 1, 'name' => 'A']);
        Product::factory()->featured()->create(['slug' => 'featured', 'sort_order' => 9]);
        $this->product('earlier', ['sort_order' => 0]);

        $this->assertSame(
            ['featured', 'earlier', 'plain-first-by-name', 'plain', 'soon'],
            $this->slugs('/en/solutions'),
        );
    }

    public function test_name_sort_ignores_case_and_breaks_ties_by_id(): void
    {
        $this->product('b', ['name' => 'beta']);
        $this->product('a', ['name' => 'Alpha']);
        $this->product('c', ['name' => 'Gamma']);
        $this->product('c2', ['name' => 'Gamma']);

        $this->assertSame(['a', 'b', 'c', 'c2'], $this->slugs('/en/solutions?sort=name'));
    }

    public function test_price_sort_uses_the_spec_buckets_without_converting_currencies(): void
    {
        Product::factory()->comingSoon()->fromPrice('1')->create(['slug' => 'soon']);
        Product::factory()->priceHidden()->create(['slug' => 'hidden']);
        Product::factory()->create(['slug' => 'on-request']);
        Product::factory()->fromPrice('500', Currency::Usd)->create(['slug' => 'usd-500']);
        Product::factory()->fromPrice('50', Currency::Usd, PricePeriod::OneTime)->create(['slug' => 'usd-50']);
        Product::factory()->fromPrice('1000000')->create(['slug' => 'uzs-million']);
        Product::factory()->fromPrice('90000', Currency::Uzs, PricePeriod::Year)->create(['slug' => 'uzs-small']);
        $this->product('broken-price', ['price_display' => 'from_price', 'price_from' => null, 'sort_order' => 200]);

        $this->assertSame(
            ['uzs-small', 'uzs-million', 'usd-50', 'usd-500', 'on-request', 'broken-price', 'hidden', 'soon'],
            $this->slugs('/en/solutions?sort=price'),
        );
    }

    public function test_price_sort_uses_featured_order_inside_unpriced_buckets(): void
    {
        $this->product('plain', ['sort_order' => 1]);
        Product::factory()->featured()->create(['slug' => 'featured', 'sort_order' => 5]);

        $this->assertSame(['featured', 'plain'], $this->slugs('/en/solutions?sort=price'));
    }

    // ---- Visibility ----

    public function test_only_published_products_are_listed(): void
    {
        $this->product('visible');
        Product::factory()->draft()->create(['slug' => 'draft-product']);
        Product::factory()->archived()->create(['slug' => 'archived-product']);
        Product::factory()->scheduled()->create(['slug' => 'scheduled-product']);
        Product::factory()->create(['slug' => 'trashed-product'])->delete();
        Product::factory()->create(['slug' => 'no-vendor', 'vendor_id' => Vendor::factory()->inactive()->create()->id]);
        Product::factory()->create(['slug' => 'no-category', 'category_id' => Category::factory()->inactive()->create()->id]);

        $response = $this->get('/en/solutions')->assertOk();

        $this->assertSame(['visible'], $response->viewData('products')->pluck('slug')->all());

        foreach (['draft-product', 'archived-product', 'scheduled-product', 'trashed-product', 'no-vendor', 'no-category'] as $slug) {
            $response->assertDontSee($slug);
        }
    }

    public function test_coming_soon_is_listed_and_shows_no_price(): void
    {
        $product = Product::factory()->comingSoon()->fromPrice('7777777')->create(['slug' => 'soon']);
        Edition::factory()->for($product)->exact('8888888')->create();

        $content = $this->get('/en/solutions')->assertOk()->assertSee('soon')->getContent();

        $this->assertStringNotContainsString("7\u{00A0}777\u{00A0}777", $content);
        $this->assertStringNotContainsString('7777777', $content);
        $this->assertStringNotContainsString("8\u{00A0}888\u{00A0}888", $content);
        $this->assertStringNotContainsString('8888888', $content);
    }

    public function test_coming_soon_never_matches_the_priced_filter(): void
    {
        Product::factory()->comingSoon()->fromPrice('100')->create();

        $this->assertSame([], $this->slugs('/en/solutions?priced=1'));
    }

    // ---- Filter options ----

    public function test_groups_with_fewer_than_two_options_are_left_out(): void
    {
        $this->product('a', [
            'deployment' => [Deployment::Cloud, Deployment::Hybrid],
            'platforms' => [Platform::Web],
            'business_sizes' => [BusinessSize::Small],
            'vendor_id' => Vendor::factory()->local()->create()->id,
        ]);

        $panel = $this->get('/en/solutions')->viewData('filterPanel');

        $this->assertSame(['deployment'], array_column($panel['groups'], 'key'));
        $this->assertTrue($panel['visible']);
        $this->assertNull($panel['priced']);
    }

    public function test_panel_is_hidden_with_a_single_product(): void
    {
        $this->product('only', [
            'deployment' => [Deployment::Cloud],
            'platforms' => [Platform::Web],
            'business_sizes' => [BusinessSize::Small],
        ]);

        $panel = $this->get('/en/solutions?deployment=cloud')->viewData('filterPanel');

        $this->assertSame(['groups' => [], 'priced' => null, 'visible' => false], $panel);
    }

    public function test_active_value_still_shows_a_chip_when_its_group_is_hidden(): void
    {
        $this->product('only', ['deployment' => [Deployment::Cloud]]);

        $chips = $this->get('/en/solutions?deployment=cloud')->viewData('activeFilters');

        $this->assertSame([['group' => 'deployment', 'value' => 'cloud', 'label' => Deployment::Cloud->label()]], array_map(
            fn (array $chip): array => array_diff_key($chip, ['url' => true]),
            $chips,
        ));
    }

    public function test_options_come_in_enum_order_and_only_with_published_products(): void
    {
        $this->product('a', ['deployment' => [Deployment::Hybrid]]);
        $this->product('b', ['deployment' => [Deployment::Cloud]]);
        Product::factory()->draft()->create(['deployment' => [Deployment::OnPremise]]);

        $groups = collect($this->get('/en/solutions')->viewData('filterPanel')['groups'])->keyBy('key');

        $this->assertSame(['cloud', 'hybrid'], array_column($groups['deployment']['options'], 'value'));
        $this->assertSame(
            [Deployment::Cloud->label(), Deployment::Hybrid->label()],
            array_column($groups['deployment']['options'], 'label'),
        );
    }

    public function test_vendors_and_industries_follow_sort_order(): void
    {
        $first = Vendor::factory()->create(['slug' => 'first', 'sort_order' => 1]);
        $second = Vendor::factory()->create(['slug' => 'second', 'sort_order' => 2]);
        $late = Industry::factory()->create(['slug' => 'late', 'sort_order' => 9]);
        $early = Industry::factory()->create(['slug' => 'early', 'sort_order' => 1]);

        $this->product('b', ['vendor_id' => $second->id])->industries()->attach($late);
        $this->product('a', ['vendor_id' => $first->id])->industries()->attach($early);

        $groups = collect($this->get('/en/solutions')->viewData('filterPanel')['groups'])->keyBy('key');

        $this->assertSame(['first', 'second'], array_column($groups['vendor']['options'], 'value'));
        $this->assertSame(['early', 'late'], array_column($groups['industry']['options'], 'value'));
    }

    public function test_options_follow_the_category_context(): void
    {
        $pos = Category::factory()->create(['slug' => 'pos']);
        $this->product('a', ['category_id' => $pos->id, 'deployment' => [Deployment::Cloud]]);
        $this->product('b', ['category_id' => $pos->id, 'deployment' => [Deployment::Cloud]]);
        $this->product('c', ['deployment' => [Deployment::Hybrid]]);

        $list = collect($this->get('/en/solutions')->viewData('filterPanel')['groups'])->keyBy('key');
        $category = collect($this->get('/en/solutions/pos')->viewData('filterPanel')['groups'])->keyBy('key');

        $this->assertArrayHasKey('deployment', $list->all());
        $this->assertArrayNotHasKey('deployment', $category->all());
    }

    public function test_priced_checkbox_appears_only_when_it_narrows_the_list(): void
    {
        $this->product('priced', ['price_display' => 'from_price', 'price_from' => '100']);
        $this->assertNull($this->get('/en/solutions')->viewData('filterPanel')['priced']);

        $this->product('on-request');
        app(CatalogCache::class)->invalidate();

        $this->assertSame(['selected' => false], $this->get('/en/solutions')->viewData('filterPanel')['priced']);
        $this->assertSame(['selected' => true], $this->get('/en/solutions?priced=1')->viewData('filterPanel')['priced']);
    }

    public function test_selection_state_and_open_flags(): void
    {
        $this->product('a', [
            'deployment' => [Deployment::Cloud], 'platforms' => [Platform::Web], 'business_sizes' => [BusinessSize::Small],
        ]);
        $this->product('b', [
            'deployment' => [Deployment::Hybrid], 'platforms' => [Platform::Ios], 'business_sizes' => [BusinessSize::Medium],
        ]);

        $groups = collect($this->get('/en/solutions?platform=ios')->viewData('filterPanel')['groups'])->keyBy('key');

        $this->assertTrue($groups['size']['open']);
        $this->assertTrue($groups['deployment']['open']);
        $this->assertTrue($groups['platform']['open']);
        $this->assertSame(1, $groups['platform']['selected_count']);
        $this->assertSame(['ios', 'web'], array_column($groups['platform']['options'], 'value'));
        $this->assertSame([true, false], array_column($groups['platform']['options'], 'selected'));
    }

    public function test_options_are_cached_per_locale_and_cleared_on_invalidate(): void
    {
        $this->product('a', ['deployment' => [Deployment::Cloud, Deployment::Hybrid]]);

        $this->get('/en/solutions');
        $this->product('b', ['deployment' => [Deployment::OnPremise]]);

        $optionValues = fn (): array => array_column(
            collect($this->get('/en/solutions')->viewData('filterPanel')['groups'])->firstWhere('key', 'deployment')['options'],
            'value',
        );

        $this->assertNotContains('on_premise', $optionValues());

        app(CatalogCache::class)->invalidate();

        $this->assertContains('on_premise', $optionValues());
    }

    public function test_option_labels_are_not_shared_between_locales(): void
    {
        $this->product('a', ['deployment' => [Deployment::Cloud, Deployment::Hybrid]]);

        $label = fn (string $locale): string => collect($this->get("/{$locale}/solutions")->viewData('filterPanel')['groups'])
            ->firstWhere('key', 'deployment')['options'][0]['label'];

        $this->assertSame(__('enums.deployment.cloud', [], 'en'), $label('en'));
        $this->assertSame(__('enums.deployment.cloud', [], 'ru'), $label('ru'));
    }

    // ---- Links: chips, sort, rail, pagination ----

    public function test_each_chip_removes_only_its_value_and_keeps_sort(): void
    {
        $this->product('a');

        $response = $this->get('/en/solutions?deployment[]=cloud&deployment[]=hybrid&priced=1&sort=name');
        $chips = collect($response->viewData('activeFilters'))->keyBy('value');

        parse_str((string) parse_url($chips['cloud']['url'], PHP_URL_QUERY), $query);
        $this->assertSame(['deployment' => ['hybrid'], 'priced' => '1', 'sort' => 'name'], $query);
        $this->assertStringEndsWith('#results', $chips['cloud']['url']);

        parse_str((string) parse_url($chips['1']['url'], PHP_URL_QUERY), $query);
        $this->assertSame(['deployment' => ['cloud', 'hybrid'], 'sort' => 'name'], $query);
    }

    public function test_sort_links_keep_filters_drop_page_and_end_at_results(): void
    {
        Product::factory()->count(13)->create(['deployment' => [Deployment::Cloud]]);

        $links = collect($this->get('/en/solutions?deployment=cloud&page=2')->viewData('sortLinks'))->keyBy('value');

        $this->assertTrue($links['featured']['current']);
        $this->assertSame(url('/en/solutions').'?deployment%5B0%5D=cloud#results', $links['featured']['url']);
        $this->assertSame(url('/en/solutions').'?deployment%5B0%5D=cloud&sort=price#results', $links['price']['url']);
    }

    public function test_rail_lists_top_level_categories_with_products_and_keeps_filters(): void
    {
        $first = Category::factory()->create(['slug' => 'first', 'sort_order' => 1]);
        $second = Category::factory()->create(['slug' => 'second', 'sort_order' => 2]);
        $parentOfOnlyChild = Category::factory()->create(['slug' => 'third', 'sort_order' => 3]);
        $child = Category::factory()->childOf($parentOfOnlyChild)->create(['slug' => 'child']);
        Category::factory()->create(['slug' => 'empty', 'sort_order' => 4]);

        $this->product('a', ['category_id' => $first->id]);
        $this->product('b', ['category_id' => $second->id]);
        $this->product('c', ['category_id' => $child->id]);

        $rail = $this->get('/en/solutions/second?sort=name&page=1')->assertOk()->viewData('categoryRail');

        $this->assertSame(['first', 'second', 'third'], array_column($rail['items'], 'slug'));
        $this->assertSame([false, true, false], array_column($rail['items'], 'current'));
        $this->assertFalse($rail['all']['current']);
        $this->assertSame(url('/en/solutions/first').'?sort=name', $rail['items'][0]['url']);
        $this->assertSame(url('/en/solutions').'?sort=name', $rail['all']['url']);
    }

    public function test_rail_is_not_built_with_one_category_or_none(): void
    {
        $this->get('/en/solutions')->assertOk()->assertViewHas('categoryRail', null);

        $this->product('a');
        $this->product('b', ['category_id' => Product::first()->category_id]);
        app(CatalogCache::class)->invalidate();

        $this->get('/en/solutions')->assertOk()->assertViewHas('categoryRail', null);
    }

    public function test_child_page_marks_parent_and_itself(): void
    {
        $parent = Category::factory()->create(['slug' => 'parent', 'sort_order' => 1]);
        $child = Category::factory()->childOf($parent)->create(['slug' => 'child', 'sort_order' => 1]);
        $sibling = Category::factory()->childOf($parent)->create(['slug' => 'sibling', 'sort_order' => 2]);
        Category::factory()->childOf($parent)->create(['slug' => 'empty-child', 'sort_order' => 3]);
        $other = Category::factory()->create(['slug' => 'other', 'sort_order' => 2]);

        $this->product('a', ['category_id' => $child->id]);
        $this->product('b', ['category_id' => $sibling->id]);
        $this->product('c', ['category_id' => $other->id]);

        $response = $this->get('/en/solutions/child')->assertOk();

        $this->assertSame([true, false], array_column($response->viewData('categoryRail')['items'], 'current'));
        $this->assertSame(['child', 'sibling'], array_column($response->viewData('childRail'), 'slug'));
        $this->assertSame([true, false], array_column($response->viewData('childRail'), 'current'));

        $this->assertSame(
            ['child', 'sibling'],
            array_column($this->get('/en/solutions/parent')->viewData('childRail'), 'slug'),
        );
    }

    public function test_pagination_has_twelve_per_page_and_keeps_filters(): void
    {
        Product::factory()->count(13)->create(['deployment' => [Deployment::Cloud]]);

        $products = $this->get('/en/solutions?deployment=cloud&sort=name&utm_source=x')->assertOk()->viewData('products');

        $this->assertCount(12, $products);
        $this->assertSame(13, $products->total());
        $this->assertSame(2, $products->lastPage());
        $this->assertStringEndsWith('#results', $products->nextPageUrl());

        parse_str((string) parse_url($products->nextPageUrl(), PHP_URL_QUERY), $query);
        $this->assertSame(['deployment' => ['cloud'], 'sort' => 'name', 'page' => '2'], $query);

        $this->assertCount(1, $this->get('/en/solutions?deployment=cloud&sort=name&page=2')->assertOk()->viewData('products'));
    }

    public function test_page_past_the_end_redirects_to_the_last_page(): void
    {
        Product::factory()->count(13)->create(['deployment' => [Deployment::Cloud]]);

        $this->get('/en/solutions?deployment=cloud&page=99')
            ->assertStatus(302)
            ->assertRedirect(url('/en/solutions').'?deployment%5B0%5D=cloud&page=2#results');
    }

    public function test_page_past_the_end_of_an_empty_list_redirects_to_page_one(): void
    {
        $this->get('/en/solutions?page=5')->assertRedirect(url('/en/solutions').'#results');
    }

    // ---- Empty states and SEO ----

    public function test_empty_states(): void
    {
        $this->get('/en/solutions')->assertOk()->assertViewHas('emptyState', 'catalog');

        Category::factory()->create(['slug' => 'empty']);
        $this->get('/en/solutions/empty')->assertOk()->assertViewHas('emptyState', 'category');

        $this->product('a', ['deployment' => [Deployment::Cloud]]);
        app(CatalogCache::class)->invalidate();

        $this->get('/en/solutions?deployment=hybrid')->assertOk()->assertViewHas('emptyState', 'filters');
        $this->get('/en/solutions')->assertOk()->assertViewHas('emptyState', null);
    }

    public function test_plain_pages_are_indexable_with_a_self_canonical(): void
    {
        Product::factory()->count(13)->create();

        $this->get('/en/solutions')
            ->assertViewHas('robots', null)
            ->assertViewHas('canonical', url('/en/solutions'));

        $this->get('/en/solutions?page=2')
            ->assertViewHas('robots', null)
            ->assertViewHas('canonical', url('/en/solutions').'?page=2');
    }

    public function test_filtered_or_sorted_pages_are_noindex_with_the_base_canonical(): void
    {
        $category = Category::factory()->create(['slug' => 'pos']);

        foreach (['/en/solutions?deployment=cloud', '/en/solutions?sort=name'] as $url) {
            $this->get($url)
                ->assertViewHas('robots', 'noindex,follow')
                ->assertViewHas('canonical', url('/en/solutions'));
        }

        $this->get('/en/solutions/pos?sort=price')
            ->assertViewHas('robots', 'noindex,follow')
            ->assertViewHas('canonical', url('/en/solutions/'.$category->slug));
    }

    // ---- Card summary ----

    public function test_card_price_uses_non_breaking_spaces(): void
    {
        Product::factory()->fromPrice('1200000')->create();

        $this->get('/en/solutions')->assertOk()->assertSee("from 1\u{00A0}200\u{00A0}000 UZS / month", false);
    }

    public function test_card_for_each_variant(): void
    {
        app()->setLocale('en');
        URL::defaults(['locale' => 'en']);

        $licence = ProductCard::for(Product::factory()->fromPrice('100')->create(['slug' => 'licence']));
        $share = ProductCard::for(Product::factory()->revenueShare()->fromPrice('100')->create(['slug' => 'share']));
        $referral = ProductCard::for(Product::factory()->referral()->create(['slug' => 'ref']));
        $hidden = ProductCard::for(Product::factory()->priceHidden()->create(['slug' => 'hidden']));
        $soon = ProductCard::for(Product::factory()->comingSoon()->referral()->fromPrice('100')->create(['slug' => 'soon']));

        $this->assertNull($licence->leadUrl);
        $this->assertNull($licence->tryUrl);
        $this->assertSame($licence->priceText, $share->priceText);
        $this->assertNull($share->tryUrl);

        $this->assertStringEndsWith('/en/go/ref', $referral->tryUrl);

        $this->assertNull($hidden->priceText);
        $this->assertStringEndsWith('/en/contact?type=price&source=card_price&product=hidden', $hidden->leadUrl);

        $this->assertTrue($soon->comingSoon);
        $this->assertNull($soon->priceText);
        $this->assertTrue($soon->price->isHidden());
        $this->assertNull($soon->tryUrl);
        $this->assertStringEndsWith('/en/contact?type=consultation&source=card_ask&product=soon', $soon->leadUrl);
    }

    public function test_tagline_falls_back_and_reports_the_other_locale(): void
    {
        app()->setLocale('en');

        $own = ProductCard::for(Product::factory()->create(['tagline' => ['en' => 'Hello', 'ru' => 'Привет']]));
        $fallback = ProductCard::for(Product::factory()->create(['tagline' => ['ru' => 'Привет']]));
        $none = ProductCard::for(Product::factory()->create(['tagline' => null]));

        $this->assertSame(['Hello', null], [$own->tagline, $own->taglineLocale]);
        $this->assertSame(['Привет', 'ru'], [$fallback->tagline, $fallback->taglineLocale]);
        $this->assertSame([null, null], [$none->tagline, $none->taglineLocale]);
    }

    public function test_main_image_is_the_first_by_sort_order_then_id(): void
    {
        $product = Product::factory()->create();
        ProductImage::factory()->for($product)->create(['path' => 'late.jpg', 'sort_order' => 5]);
        ProductImage::factory()->for($product)->create(['path' => 'first.jpg', 'sort_order' => 1]);
        ProductImage::factory()->for($product)->create(['path' => 'tie.jpg', 'sort_order' => 1]);

        $this->assertSame('first.jpg', Product::query()->forCard()->find($product->id)->mainImage->path);
    }

    // ---- Queries ----

    public function test_query_count_does_not_grow_with_the_number_of_products(): void
    {
        // The footer's contacts are cached after the first read; warm them so both counts see the same thing.
        app(SiteContacts::class)->phone();

        $seed = function (int $count): void {
            $industry = Industry::factory()->create();

            Product::factory()->count($count)->create()->each(function (Product $product) use ($industry): void {
                ProductImage::factory()->for($product)->count(2)->create();
                $product->industries()->attach($industry);
            });
        };

        $countQueries = function (): int {
            app(CatalogCache::class)->invalidate();
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/en/solutions')->assertOk();
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $count;
        };

        $seed(2);
        $few = $countQueries();

        $seed(10);
        $many = $countQueries();

        $this->assertSame($few, $many);
    }

    public function test_cards_trigger_no_lazy_loading(): void
    {
        Product::factory()->count(3)->create()->each(
            fn (Product $product) => ProductImage::factory()->for($product)->create(),
        );

        Model::preventLazyLoading();

        try {
            $this->get('/en/solutions')->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_warm_cache_skips_the_filter_queries(): void
    {
        Product::factory()->create();

        $this->get('/en/solutions')->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/en/solutions')->assertOk();
        $queries = array_column(DB::getQueryLog(), 'query');
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(4, count($queries), implode("\n", $queries));
    }

    // ---- Data safety ----

    public function test_internal_commercial_data_never_reaches_public_output(): void
    {
        $referral = Product::factory()->referral('https://vendor.example.com/signup?ref=secret-ref')->create([
            'commercial_notes' => 'Secret terms of the deal',
            'slug' => 'ref-product',
        ]);
        Product::factory()->revenueShare('37.50')->create(['commercial_notes' => 'More secret notes']);
        $category = Category::factory()->create(['slug' => 'pos']);
        Product::factory()->referral('https://vendor.example.com/signup?ref=secret-ref')->create(['category_id' => $category->id]);

        foreach (['/en/solutions', '/ru/solutions', '/uz/solutions', '/en/solutions/pos'] as $url) {
            $response = $this->get($url)->assertOk();

            $response->assertDontSee('vendor.example.com');
            $response->assertDontSee('secret-ref');
            $response->assertDontSee('37.50');
            $response->assertDontSee('Secret terms');
            $response->assertDontSee('secret notes');

            foreach (['enums.sales_model.referral', 'enums.sales_model.license_resale', 'enums.sales_model.revenue_share'] as $key) {
                $response->assertDontSee(__($key));
            }
        }

        $this->get('/en/solutions')->assertSee('/en/go/'.$referral->slug);
    }

    public function test_filters_value_object_counts_values_not_groups(): void
    {
        $filters = SolutionFilters::fromQuery(['deployment' => ['cloud', 'hybrid'], 'size' => 'small', 'priced' => '1'], [], []);

        $this->assertSame(4, $filters->activeCount());
        $this->assertSame($filters->resultHash(), $filters->withPage(4)->resultHash());
    }

    public function test_group_values_are_normalized_to_one_order(): void
    {
        $one = SolutionFilters::fromQuery(['deployment' => ['hybrid', 'cloud', 'cloud']], [], []);
        $two = SolutionFilters::fromQuery(['deployment' => ['cloud', 'hybrid']], [], []);

        $this->assertSame(['cloud', 'hybrid'], $one->values('deployment'));
        $this->assertSame($one->resultHash(), $two->resultHash());
    }
}
