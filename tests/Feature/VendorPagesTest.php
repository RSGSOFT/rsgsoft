<?php

namespace Tests\Feature;

use App\Actions\Admin\Catalog\SaveVendor;
use App\Enums\Locale;
use App\Enums\PartnerLevel;
use App\Enums\ProductStatus;
use App\Enums\SalesModel;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\CatalogCache;
use App\Services\SiteContacts;
use App\Services\VendorCard;
use App\Services\VendorPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Vendor list and vendor page data (catalog spec §6, §9.3). The markup is pinned when frontend-blade builds the views.
 */
class VendorPagesTest extends TestCase
{
    use RefreshDatabase;

    private function vendor(array $attributes = []): Vendor
    {
        return Vendor::factory()->create(['slug' => 'acme', 'name' => 'Acme', ...$attributes]);
    }

    private function product(Vendor $vendor, array $attributes = []): Product
    {
        return Product::factory()->create(['vendor_id' => $vendor->id, ...$attributes]);
    }

    private function list(string $locale = 'en'): TestResponse
    {
        return $this->get('/'.$locale.'/vendors');
    }

    private function show(string $query = '', string $slug = 'acme', string $locale = 'en'): TestResponse
    {
        return $this->get('/'.$locale.'/vendors/'.$slug.$query);
    }

    private function page(string $query = '', string $slug = 'acme', string $locale = 'en'): VendorPage
    {
        return $this->show($query, $slug, $locale)->assertOk()->viewData('page');
    }

    /**
     * @return list<string>
     */
    private function listedNames(): array
    {
        return array_column($this->list()->assertOk()->viewData('vendors'), 'name');
    }

    /**
     * @return array<string, array{0: Locale}>
     */
    public static function locales(): array
    {
        return array_combine(Locale::values(), array_map(fn (Locale $locale): array => [$locale], Locale::cases()));
    }

    #[DataProvider('locales')]
    public function test_both_routes_render_in_every_locale(Locale $locale): void
    {
        $this->product($this->vendor());

        $this->list($locale->value)->assertOk()->assertViewIs('pages.vendors.index')->assertSee('Acme');
        $this->show('', 'acme', $locale->value)->assertOk()->assertViewIs('pages.vendors.show')->assertSee('Acme');
    }

    public function test_the_vendor_route_keeps_the_slug_parameter_used_by_product_pages(): void
    {
        $this->assertStringEndsWith('/en/vendors/acme', route('vendors.show', ['locale' => 'en', 'slug' => 'acme']));
    }

    public function test_unknown_vendor_is_404(): void
    {
        $this->show('', 'nobody')->assertNotFound();
    }

    public function test_inactive_vendor_is_404_even_with_a_product(): void
    {
        $vendor = $this->vendor(['is_active' => false]);
        $this->product($vendor);

        $this->show()->assertNotFound();
        $this->assertSame([], $this->listedNames());
    }

    public function test_list_leaves_out_vendors_with_no_published_product(): void
    {
        $this->product($this->vendor(['slug' => 'live', 'name' => 'Live']));
        $this->vendor(['slug' => 'nothing', 'name' => 'Nothing']);
        $this->product($this->vendor(['slug' => 'draft', 'name' => 'Only draft']), ['status' => ProductStatus::Draft]);
        $this->product($this->vendor(['slug' => 'archived', 'name' => 'Only archived']), ['status' => ProductStatus::Archived]);
        $this->product($this->vendor(['slug' => 'future', 'name' => 'Only future']), ['published_at' => now()->addDay()]);
        $this->product($this->vendor(['slug' => 'cat', 'name' => 'Only hidden category']), [
            'category_id' => Category::factory()->create(['is_active' => false])->id,
        ]);

        $this->assertSame(['Live'], $this->listedNames());
    }

    public function test_list_counts_only_published_products(): void
    {
        $vendor = $this->vendor();
        $this->product($vendor);
        $this->product($vendor, ['status' => ProductStatus::ComingSoon, 'published_at' => null]);
        $this->product($vendor, ['status' => ProductStatus::Draft]);
        $this->product($vendor, ['status' => ProductStatus::Archived]);
        $this->product($vendor, ['published_at' => now()->addDay()]);
        $this->product($vendor, ['category_id' => Category::factory()->create(['is_active' => false])->id]);
        $this->product($vendor, [
            'category_id' => Category::factory()->create([
                'parent_id' => Category::factory()->create(['is_active' => false])->id,
            ])->id,
        ]);
        $this->product($vendor)->delete();

        $card = $this->list()->viewData('vendors')[0];

        $this->assertSame(2, $card['productCount']);
        $this->assertSame('2 solutions', $card['productCountLabel']);
    }

    public function test_list_count_uses_russian_plural_forms(): void
    {
        $vendor = $this->vendor();
        Product::factory()->count(5)->create(['vendor_id' => $vendor->id]);

        $this->assertSame('5 решений', $this->list('ru')->viewData('vendors')[0]['productCountLabel']);
    }

    public function test_list_is_ordered_by_sort_order_then_name(): void
    {
        $this->product($this->vendor(['slug' => 'c', 'name' => 'Charlie', 'sort_order' => 20]));
        $this->product($this->vendor(['slug' => 'b', 'name' => 'Bravo', 'sort_order' => 10]));
        $this->product($this->vendor(['slug' => 'a', 'name' => 'Alpha', 'sort_order' => 10]));

        $this->assertSame(['Alpha', 'Bravo', 'Charlie'], $this->listedNames());
    }

    public function test_list_card_shape(): void
    {
        $this->product($this->vendor(['country' => 'UZ', 'market' => 'local', 'partner_level' => PartnerLevel::Reseller]));

        $card = $this->list()->viewData('vendors')[0];

        $this->assertSame(
            ['name', 'url', 'logoUrl', 'badge', 'country', 'market', 'productCount', 'productCountLabel'],
            array_keys($card),
        );
        $this->assertSame(url('/en/vendors/acme'), $card['url']);
        $this->assertSame('Uzbekistan', $card['country']);
        $this->assertSame('Local', $card['market']);
        $this->assertSame(['level' => PartnerLevel::Reseller, 'label' => 'Reseller'], $card['badge']);
    }

    public function test_list_with_no_vendors_still_renders(): void
    {
        $this->list()->assertOk()->assertViewHas('vendors', [])->assertSee('source=catalog_empty', false);
    }

    public function test_list_seo(): void
    {
        $seo = $this->list()->viewData('seo');

        $this->assertSame('Vendors', $seo['title']);
        $this->assertSame('Whose software we sell and implement.', $seo['description']);
        $this->assertSame(url('/en/vendors'), $seo['canonical']);
        $this->assertNull($seo['robots']);
    }

    public function test_list_query_count_does_not_grow_with_vendors_or_products(): void
    {
        // The footer's contacts are cached after the first read; warm them so both counts see the same thing.
        app(SiteContacts::class)->phone();

        $this->product($this->vendor());
        $small = $this->countQueries(fn () => $this->list()->assertOk());

        foreach (range(1, 6) as $number) {
            $vendor = Vendor::factory()->create();
            Product::factory()->count(3)->create(['vendor_id' => $vendor->id]);
        }

        app(CatalogCache::class)->invalidate();

        $this->assertSame($small, $this->countQueries(fn () => $this->list()->assertOk()));
        $this->assertCount(7, $this->list()->viewData('vendors'));
    }

    public function test_vendor_page_query_count_does_not_grow_with_products(): void
    {
        // The footer's contacts are cached after the first read; warm them so both counts see the same thing.
        app(SiteContacts::class)->phone();

        $vendor = $this->vendor();
        $this->product($vendor);
        $small = $this->countQueries(fn () => $this->show()->assertOk());

        Product::factory()->count(11)->create(['vendor_id' => $vendor->id]);
        app(CatalogCache::class)->invalidate();

        $this->assertSame($small, $this->countQueries(fn () => $this->show()->assertOk()));
    }

    private function countQueries(callable $request): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $request();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_list_counts_are_cached_and_a_vendor_save_invalidates_them(): void
    {
        $vendor = $this->vendor();
        $this->product($vendor);
        $this->assertSame(['Acme'], $this->listedNames());

        Product::query()->delete();
        $this->assertSame(['Acme'], $this->listedNames(), 'The count comes from the cache until the catalog changes.');

        app(SaveVendor::class)->handle($vendor, ['sort_order' => 5]);
        $this->assertSame([], $this->listedNames());
    }

    public function test_deactivating_a_vendor_takes_effect_without_the_cache(): void
    {
        $vendor = $this->vendor();
        $this->product($vendor);
        $this->assertSame(['Acme'], $this->listedNames());
        $this->show()->assertOk();

        $vendor->update(['is_active' => false]);

        $this->assertSame([], $this->listedNames());
        $this->show()->assertNotFound();
    }

    public function test_page_shows_only_published_products(): void
    {
        $vendor = $this->vendor();
        $live = $this->product($vendor, ['name' => 'Live product']);
        $soon = $this->product($vendor, ['name' => 'Soon product', 'status' => ProductStatus::ComingSoon]);
        $this->product($vendor, ['name' => 'Draft product', 'status' => ProductStatus::Draft]);
        $this->product($vendor, ['name' => 'Archived product', 'status' => ProductStatus::Archived]);
        $this->product($vendor, ['name' => 'Future product', 'published_at' => now()->addDay()]);
        $this->product($vendor, ['name' => 'Hidden category', 'category_id' => Category::factory()->create(['is_active' => false])->id]);
        $this->product(Vendor::factory()->create(), ['name' => 'Other vendor']);

        $response = $this->show()->assertOk();

        $response->assertSee('Live product')->assertSee('Soon product');
        $response->assertDontSee('Draft product')->assertDontSee('Archived product')->assertDontSee('Future product');
        $response->assertDontSee('Hidden category')->assertDontSee('Other vendor');

        $page = $response->viewData('page');
        $this->assertEqualsCanonicalizing([$live->id, $soon->id], $page->products->pluck('id')->all());
        $this->assertSame('2 solutions', $page->productsCount);
        $this->assertTrue($page->products->first()->relationLoaded('mainImage'));
    }

    public function test_page_paginates_twelve_products(): void
    {
        $vendor = $this->vendor();
        Product::factory()->count(13)->create(['vendor_id' => $vendor->id]);

        $first = $this->page();
        $second = $this->page('?page=2');

        $this->assertCount(12, $first->products);
        $this->assertSame(13, $first->products->total());
        $this->assertCount(1, $second->products);
        $this->assertSame(url('/en/vendors/acme').'?page=2#results', $first->products->nextPageUrl());
        $this->assertSame(url('/en/vendors/acme'), $first->seo['canonical']);
        $this->assertSame(url('/en/vendors/acme').'?page=2', $second->seo['canonical']);
        $this->assertNull($second->seo['robots']);
    }

    public function test_page_past_the_end_redirects_to_the_last_page(): void
    {
        $vendor = $this->vendor();
        Product::factory()->count(13)->create(['vendor_id' => $vendor->id]);

        $this->show('?page=9')->assertRedirect(url('/en/vendors/acme').'?page=2#results');
    }

    public function test_one_page_past_the_end_redirects_to_the_bare_url(): void
    {
        $this->product($this->vendor());

        $this->show('?page=9')->assertRedirect(url('/en/vendors/acme').'#results');
    }

    public function test_invalid_page_falls_back_to_the_first(): void
    {
        $this->product($this->vendor());

        foreach (['?page=abc', '?page=-1', '?page[]=x'] as $query) {
            $this->assertSame(1, $this->page($query)->products->currentPage());
        }
    }

    public function test_active_vendor_without_products_renders_empty_and_noindex(): void
    {
        $this->vendor();

        $response = $this->show()->assertOk();
        $page = $response->viewData('page');

        $this->assertTrue($page->isEmpty);
        $this->assertSame('noindex,follow', $page->seo['robots']);
        $this->assertSame('0 solutions', $page->productsCount);
        $response->assertSee('<meta name="robots" content="noindex,follow">', false);
        $response->assertSee('No solutions published yet');
        $this->assertSame([], $this->list()->viewData('vendors'));
    }

    public function test_vendor_with_products_is_indexable(): void
    {
        $this->product($this->vendor());

        $page = $this->page();

        $this->assertFalse($page->isEmpty);
        $this->assertNull($page->seo['robots']);
        $this->show()->assertDontSee('name="robots"', false);
    }

    public function test_lead_link_carries_type_source_and_vendor(): void
    {
        $this->product($this->vendor());

        $this->assertSame(
            url('/en/contact').'?type=consultation&source=vendor_page&vendor=acme',
            $this->page()->leadUrl,
        );
    }

    /**
     * @return array<string, array{0: PartnerLevel, 1: string, 2: string, 3: string}>
     */
    public static function levelSentences(): array
    {
        return [
            'own product' => [
                PartnerLevel::OwnProduct,
                "RSG SOFT's own product.",
                'Собственный продукт RSG SOFT.',
                'RSG SOFTning oʻz mahsuloti.',
            ],
            'certified partner' => [
                PartnerLevel::CertifiedPartner,
                'RSG SOFT is a certified partner of Acme.',
                'RSG SOFT — сертифицированный партнёр Acme.',
                'RSG SOFT — Acme sertifikatlangan hamkori.',
            ],
            'reseller' => [
                PartnerLevel::Reseller,
                'RSG SOFT resells Acme software.',
                'RSG SOFT продаёт ПО Acme.',
                'RSG SOFT Acme dasturlarini sotadi.',
            ],
        ];
    }

    #[DataProvider('levelSentences')]
    public function test_each_level_has_its_sentence_and_badge_in_every_locale(PartnerLevel $level, string $en, string $ru, string $uz): void
    {
        $this->product($this->vendor(['partner_level' => $level]));

        foreach (['en' => $en, 'ru' => $ru, 'uz' => $uz] as $locale => $sentence) {
            $page = $this->page('', 'acme', $locale);

            $this->assertSame($sentence, $page->sentence);
            $this->assertSame($level, $page->badge['level']);
            $this->assertSame(trans('enums.partner_level.'.$level->value, [], $locale), $page->badge['label']);
        }
    }

    public function test_referral_vendor_has_no_badge_and_no_sentence_anywhere(): void
    {
        $vendor = $this->vendor(['partner_level' => PartnerLevel::Referral]);
        $this->product($vendor, ['slug' => 'ref-product']);

        foreach (Locale::values() as $locale) {
            $page = $this->page('', 'acme', $locale);

            $this->assertNull($page->badge);
            $this->assertNull($page->sentence);
            $this->assertNull($this->list($locale)->viewData('vendors')[0]['badge']);
        }

        $this->assertNull($this->get('/en/products/ref-product')->viewData('page')->vendor['badge']);
        $this->show()->assertDontSee(__('enums.partner_level.referral'));
    }

    public function test_hero_data(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('vendors/thumbs/acme-360.webp', 'x');

        $this->product($this->vendor([
            'logo' => 'vendors/acme.png',
            'country' => 'UZ',
            'market' => 'global',
            'website_url' => 'https://acme.example',
            'description' => ['en' => "# About\n\nSome **bold** text.", 'ru' => 'Текст'],
        ]));

        $page = $this->page();

        $this->assertStringEndsWith('vendors/thumbs/acme-360.webp', $page->logoUrl);
        $this->assertSame('Acme', $page->name);
        $this->assertSame('Uzbekistan', $page->country);
        $this->assertSame('Global', $page->market);
        $this->assertSame('https://acme.example', $page->websiteUrl);
        $this->assertSame("<h2>About</h2>\n<p>Some <strong>bold</strong> text.</p>", $page->description->toHtml());
        $this->assertNull($page->descriptionLocale);
        $this->assertSame('Acme solutions', $page->productsTitle);
        $this->assertSame(
            [['url' => url('/en'), 'label' => 'Home'], ['url' => url('/en/vendors'), 'label' => 'Vendors'], ['url' => null, 'label' => 'Acme']],
            $page->breadcrumbs,
        );

        $this->assertSame('Узбекистан', $this->page('', 'acme', 'ru')->country);
    }

    public function test_logo_falls_back_to_the_original_and_is_null_without_one(): void
    {
        Storage::fake('public');

        $this->product($this->vendor(['logo' => 'vendors/acme.png']));
        $this->assertStringEndsWith('vendors/acme.png', $this->page()->logoUrl);

        Vendor::where('slug', 'acme')->update(['logo' => null]);
        $this->assertNull($this->page()->logoUrl);
    }

    public function test_description_in_another_locale_is_marked(): void
    {
        $this->product($this->vendor(['description' => ['ru' => 'Только русский']]));

        $page = $this->page();

        $this->assertSame('<p>Только русский</p>', $page->description->toHtml());
        $this->assertSame('ru', $page->descriptionLocale);
    }

    public function test_description_is_sanitized(): void
    {
        $this->product($this->vendor([
            'description' => ['en' => "<script>alert(1)</script>\n\n[link](javascript:alert(1))"],
        ]));

        $html = (string) $this->page()->description;

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_javascript_website_url_is_dropped(): void
    {
        $this->product($this->vendor(['website_url' => 'javascript:alert(1)']));

        $this->assertNull($this->page()->websiteUrl);
        $this->show()->assertDontSee('javascript:alert(1)', false);
    }

    public function test_seo_uses_the_description_trimmed_like_the_product_page(): void
    {
        $this->product($this->vendor(['description' => ['en' => '**Bold** '.str_repeat('word ', 60)]]));

        $seo = $this->page()->seo;

        $this->assertSame('Acme', $seo['title']);
        $this->assertStringStartsWith('Bold word', $seo['description']);
        $this->assertStringNotContainsString('**', $seo['description']);
        $this->assertLessThanOrEqual(163, mb_strlen($seo['description']));
        $this->assertStringEndsWith('...', $seo['description']);
        $this->assertSame(url('/en/vendors/acme'), $seo['canonical']);
    }

    public function test_seo_description_falls_back_to_a_translated_line(): void
    {
        $this->product($this->vendor(['description' => null]));

        $this->assertSame('Acme solutions', $this->page()->seo['description']);
        $this->assertSame('Решения Acme', $this->page('', 'acme', 'ru')->seo['description']);
    }

    public function test_hreflang_links_are_clean_on_a_paginated_page(): void
    {
        $vendor = $this->vendor();
        Product::factory()->count(13)->create(['vendor_id' => $vendor->id]);

        $response = $this->show('?page=2')->assertOk();

        foreach (Locale::values() as $locale) {
            $response->assertSee('hreflang="'.$locale.'" href="'.url('/'.$locale.'/vendors/acme').'"', false);
        }
    }

    public function test_public_html_has_no_commercial_data(): void
    {
        $vendor = $this->vendor(['partner_level' => PartnerLevel::Referral]);
        $this->product($vendor, [
            'status' => ProductStatus::Active,
            'sales_model' => SalesModel::Referral,
            'referral_url' => 'https://secret.example/ref/123',
            'revenue_share_percent' => '37.50',
            'commercial_notes' => 'Top secret margin',
        ]);
        $this->product($vendor, [
            'sales_model' => SalesModel::RevenueShare,
            'revenue_share_percent' => '41.25',
            'commercial_notes' => 'Another secret',
        ]);

        foreach ([$this->list(), $this->show()] as $response) {
            $html = $response->assertOk()->getContent();

            foreach (['secret.example', 'referral_url', 'revenue_share', '37.50', '41.25', 'commercial_notes', 'secret margin', 'Another secret', 'sales_model'] as $needle) {
                $this->assertStringNotContainsString($needle, $html);
            }

            foreach (SalesModel::cases() as $model) {
                $this->assertStringNotContainsString($model->label(), $html);
            }
        }
    }

    public function test_product_page_vendor_block_keeps_its_shape(): void
    {
        $vendor = $this->vendor(['country' => 'UZ', 'partner_level' => PartnerLevel::OwnProduct, 'description' => ['en' => '**Text**']]);
        $this->product($vendor, ['slug' => 'demo-product']);

        $block = $this->get('/en/products/demo-product')->assertOk()->viewData('page')->vendor;

        $this->assertSame(
            ['name', 'url', 'logoUrl', 'badge', 'country', 'market', 'description', 'websiteUrl'],
            array_keys($block),
        );
        $this->assertSame('Text', $block['description']);
        $this->assertSame($vendor->website_url, $block['websiteUrl']);
        $this->assertSame(VendorCard::wide($vendor), $block);
    }
}
