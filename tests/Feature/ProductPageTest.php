<?php

namespace Tests\Feature;

use App\Enums\FeatureValue;
use App\Enums\IntegrationType;
use App\Enums\LicenseType;
use App\Enums\PartnerLevel;
use App\Enums\SalesModel;
use App\Models\Category;
use App\Models\Edition;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Integration;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Vendor;
use App\Services\ProductPage;
use App\Services\SiteContacts;
use App\Support\SafeMarkdown;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The product page (catalog spec §5, §9.2). Assertions read the rendered HTML or the view model, so they hold
 * when frontend-blade replaces the placeholder view.
 */
class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        return Product::factory()->create(['slug' => 'demo-product', 'name' => 'Demo Product', ...$attributes]);
    }

    private function page(string $slug = 'demo-product', string $locale = 'en'): TestResponse
    {
        return $this->get('/'.$locale.'/products/'.$slug);
    }

    private function model(string $slug = 'demo-product'): ProductPage
    {
        return $this->page($slug)->assertOk()->viewData('page');
    }

    private function attachFeature(Product $product, FeatureGroup $group, string $name, ?FeatureValue $value, ?string $note = null): Feature
    {
        $feature = Feature::factory()->create(['feature_group_id' => $group->id, 'name' => ['en' => $name]]);

        if ($value !== null) {
            $product->features()->attach($feature->id, [
                'value' => $value->value,
                'note' => $note === null ? null : ['en' => $note],
            ]);
        }

        return $feature;
    }

    public function test_published_products_render_in_every_locale(): void
    {
        $this->product();
        Product::factory()->comingSoon()->create(['slug' => 'soon']);

        foreach (['uz', 'ru', 'en'] as $locale) {
            $this->page('demo-product', $locale)->assertOk()->assertSee('Demo Product');
            $this->page('soon', $locale)->assertOk();
        }
    }

    /**
     * @return array<string, array{Closure(): Product}>
     */
    public static function hiddenProductProvider(): array
    {
        return [
            'draft' => [fn () => Product::factory()->draft()->create()],
            'archived' => [fn () => Product::factory()->archived()->create()],
            'scheduled' => [fn () => Product::factory()->scheduled()->create()],
            'inactive vendor' => [fn () => Product::factory()->create(['vendor_id' => Vendor::factory()->inactive()])],
            'inactive category' => [fn () => Product::factory()->create(['category_id' => Category::factory()->inactive()])],
            'inactive parent category' => [function () {
                $child = Category::factory()->childOf(Category::factory()->inactive()->create())->create();

                return Product::factory()->create(['category_id' => $child->id]);
            }],
            'soft deleted' => [function () {
                $product = Product::factory()->create();
                $product->delete();

                return $product;
            }],
        ];
    }

    /**
     * @param  Closure(): Product  $create
     */
    #[DataProvider('hiddenProductProvider')]
    public function test_unpublished_products_are_not_found(Closure $create): void
    {
        $this->page($create()->slug)->assertNotFound();
    }

    public function test_an_unknown_slug_is_not_found(): void
    {
        $this->page('nothing-here')->assertNotFound();
    }

    public function test_coming_soon_shows_no_price_anywhere(): void
    {
        $product = $this->product(['status' => 'coming_soon', 'price_display' => 'from_price', 'price_from' => '7654321', 'currency' => 'UZS', 'price_period' => 'month']);
        $paid = Edition::factory()->exact('1234567')->create(['product_id' => $product->id, 'name' => 'Paid plan', 'limits' => ['users' => 77], 'sort_order' => 1]);
        Edition::factory()->create(['product_id' => $product->id, 'name' => 'Gratis tier', 'license_type' => LicenseType::Free, 'sort_order' => 2]);

        $response = $this->page()->assertOk()
            ->assertSee('Paid plan')
            ->assertDontSee(__('price.free', [], 'en'))
            ->assertDontSee(__('price.on_request', [], 'en'))
            ->assertDontSee(__('catalog.cta.request_price', [], 'en'))
            ->assertDontSee(__('catalog.cta.request_plan', [], 'en'))
            ->assertDontSee('/go/')
            ->assertDontSee('type=price', false);

        $html = str_replace("\u{00A0}", ' ', $response->getContent());
        $this->assertStringNotContainsString('1 234 567', $html);
        $this->assertStringNotContainsString('7 654 321', $html);

        /** @var ProductPage $page */
        $page = $response->viewData('page');
        $this->assertTrue($page->comingSoon);
        $this->assertNull($page->priceText);
        $this->assertNull($page->plans[0]->priceText);
        $this->assertSame([], $page->plans[0]->limits);
        $this->assertNull($page->plans[0]->licenseType);
        $this->assertStringContainsString('edition='.$paid->slug, $page->plans[0]->cta['href']);
        $this->assertSame(__('catalog.cta.ask_product', [], 'en'), $page->plans[0]->cta['label']);
        $this->assertNull($page->ctas->heroSecondary);
        $this->assertNull($page->ctas->stickySecondary);
        $this->assertNotContains('implementation', array_column($page->sections, 'key'));
    }

    public function test_active_products_show_edition_prices_and_stated_limits(): void
    {
        $product = $this->product(['status' => 'active']);
        Edition::factory()->exact('1234567')->create(['product_id' => $product->id, 'limits' => ['users' => 10, 'stores' => null, 'terminals' => 0]]);

        $page = $this->model();

        $this->assertStringContainsString('1 234 567', str_replace("\u{00A0}", ' ', (string) $page->plans[0]->priceText));
        $this->assertSame([['key' => 'users', 'label' => 'Users', 'value' => 10]], $page->plans[0]->limits);
    }

    public function test_only_the_first_recommended_plan_is_recommended(): void
    {
        $product = $this->product();
        Edition::factory()->create(['product_id' => $product->id, 'sort_order' => 1]);
        Edition::factory()->recommended()->create(['product_id' => $product->id, 'sort_order' => 2]);
        Edition::factory()->recommended()->create(['product_id' => $product->id, 'sort_order' => 3]);

        $this->assertSame([false, true, false], array_map(fn ($plan) => $plan->recommended, $this->model()->plans));
    }

    public function test_features_list_shown_values_and_never_no_or_unknown(): void
    {
        $product = $this->product();
        $group = FeatureGroup::factory()->create(['name' => ['en' => 'Sales group'], 'sort_order' => 1]);
        $hiddenGroup = FeatureGroup::factory()->create(['name' => ['en' => 'Empty group'], 'sort_order' => 2]);

        $this->attachFeature($product, $group, 'Feature yes', FeatureValue::Yes, 'Yes note');
        $this->attachFeature($product, $group, 'Feature partial', FeatureValue::Partial);
        $this->attachFeature($product, $group, 'Feature addon', FeatureValue::Addon);
        $this->attachFeature($product, $group, 'Feature refused', FeatureValue::No);
        $this->attachFeature($product, $group, 'Feature unknown', null);
        $this->attachFeature($product, $hiddenGroup, 'Only refused', FeatureValue::No);

        $response = $this->page()->assertOk()
            ->assertSee('Feature yes')
            ->assertSee('Yes note')
            ->assertSee('Feature partial')
            ->assertSee('Feature addon')
            ->assertDontSee('Feature refused')
            ->assertDontSee('Feature unknown')
            ->assertDontSee('Only refused')
            ->assertDontSee('Empty group');

        $groups = $response->viewData('page')->featureGroups;
        $this->assertCount(1, $groups);
        $this->assertTrue($groups[0]['open']);
        $this->assertSame(3, $groups[0]['count']);
    }

    public function test_feature_groups_and_features_follow_their_sort_order(): void
    {
        $product = $this->product();
        $second = FeatureGroup::factory()->create(['name' => ['en' => 'Second'], 'sort_order' => 2]);
        $first = FeatureGroup::factory()->create(['name' => ['en' => 'First'], 'sort_order' => 1]);

        $this->attachFeature($product, $second, 'Z', FeatureValue::Yes);
        $late = $this->attachFeature($product, $first, 'Late', FeatureValue::Yes);
        $early = $this->attachFeature($product, $first, 'Early', FeatureValue::Yes);
        $late->update(['sort_order' => 9]);
        $early->update(['sort_order' => 1]);

        $groups = $this->model()->featureGroups;

        $this->assertSame(['First', 'Second'], array_column($groups, 'name'));
        $this->assertSame(['Early', 'Late'], array_column($groups[0]['features'], 'name'));
        $this->assertSame([true, false], array_column($groups, 'open'));
    }

    public function test_sections_without_data_vanish_and_bands_alternate(): void
    {
        $this->product(['description' => null]);

        $page = $this->model();

        $this->assertSame(['implementation', 'vendor'], array_column($page->sections, 'key'));
        $this->assertSame(['bg', 'surface'], array_column($page->sections, 'band'));
        $this->assertSame([], $page->jumpNav);
        $this->assertSame([], $page->plans);
        $this->assertNull($page->brochure);
        $this->assertNull($page->videoUrl);
    }

    public function test_a_full_product_has_every_section_in_order(): void
    {
        Storage::fake('public');
        $product = $this->product(['description' => ['en' => 'Text'], 'video_url' => 'https://video.example.com/a']);
        Edition::factory()->create(['product_id' => $product->id]);
        $this->attachFeature($product, FeatureGroup::factory()->create(), 'Any', FeatureValue::Yes);
        $product->industries()->attach(Industry::factory()->create());

        $page = $this->model();

        $this->assertSame(['overview', 'plans', 'features', 'fit', 'implementation', 'materials', 'vendor'], array_column($page->sections, 'key'));
        $this->assertSame(['bg', 'surface', 'bg', 'surface', 'bg', 'surface', 'bg'], array_column($page->sections, 'band'));
        $this->assertCount(7, $page->jumpNav);
    }

    public function test_fit_lists_industries_integrations_by_type_and_hardware_with_notes(): void
    {
        $product = $this->product();
        $industry = Industry::factory()->create(['name' => ['en' => 'Retail trade'], 'slug' => 'retail']);
        $integration = Integration::factory()->create(['name' => 'One C', 'type' => IntegrationType::cases()[0]]);
        $hardware = HardwareType::factory()->create(['name' => ['en' => 'Scanner']]);

        $product->industries()->attach($industry);
        $product->integrations()->attach($integration->id, ['note' => ['en' => 'Integration note']]);
        $product->hardwareTypes()->attach($hardware->id, ['note' => ['en' => 'Hardware note']]);

        $page = $this->model();

        $this->assertStringEndsWith('/en/solutions?industry=retail', $page->industries[0]['url']);
        $this->assertSame(IntegrationType::cases()[0], $page->integrationGroups[0]['type']);
        $this->assertSame('Integration note', $page->integrationGroups[0]['items'][0]['note']);
        $this->assertSame(['name' => 'Scanner', 'note' => 'Hardware note'], $page->hardware[0]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function salesModelProvider(): array
    {
        return array_combine(SalesModel::values(), array_map(fn (string $value) => [$value], SalesModel::values()));
    }

    #[DataProvider('salesModelProvider')]
    public function test_commercial_terms_never_reach_the_page(string $model): void
    {
        $product = $this->product([
            'sales_model' => $model,
            'referral_url' => $model === 'referral' ? 'https://vendor.example.com/ref/secret-code' : null,
            'revenue_share_percent' => $model === 'revenue_share' ? '37.25' : null,
            'commercial_notes' => 'Secret contract terms',
            'vendor_id' => Vendor::factory()->create(['partner_level' => PartnerLevel::Referral]),
        ]);
        DB::table('products')->where('id', $product->id)->update(['referral_clicks' => 90817]);

        $response = $this->page()->assertOk();

        $secrets = ['secret-code', 'vendor.example.com', '37.25', 'Secret contract terms', '90817', 'license_resale', 'revenue_share', 'sales_model'];

        foreach (SalesModel::cases() as $case) {
            $secrets[] = __('enums.sales_model.'.$case->value, [], 'en');
        }
        $secrets[] = __('enums.partner_level.referral', [], 'en');

        foreach ($secrets as $secret) {
            $response->assertDontSee($secret, false);
        }

        $dump = print_r($response->viewData('page'), true);
        foreach (['secret-code', 'Secret contract terms', '37.25', '90817'] as $secret) {
            $this->assertStringNotContainsString($secret, $dump);
        }
    }

    public function test_revenue_share_looks_exactly_like_licence_resale(): void
    {
        $product = $this->product();
        $licence = $this->page()->getContent();

        DB::table('products')->where('id', $product->id)->update(['sales_model' => 'revenue_share', 'revenue_share_percent' => '20']);

        $this->assertSame($licence, $this->page()->getContent());
    }

    public function test_licence_products_lead_with_a_demo_and_offer_a_price(): void
    {
        $this->product();

        $ctas = $this->model()->ctas;

        $this->assertSame(__('ui.cta.request_demo', [], 'en'), $ctas->heroPrimary['label']);
        $this->assertStringContainsString('type=demo&source=product_hero&product=demo-product', $ctas->heroPrimary['href']);
        $this->assertStringContainsString('type=price&source=product_hero_price&product=demo-product', $ctas->heroSecondary['href']);
        $this->assertStringContainsString('source=product_sticky&', $ctas->stickyPrimary['href']);
        $this->assertStringContainsString('source=product_sticky_price&', $ctas->stickySecondary['href']);
        $this->assertStringContainsString('source=product_final&', $ctas->finalPrimary['href']);
        $this->assertStringContainsString('type=demo&source=product_header&', $ctas->header['href']);
        $this->assertSame('ghost', $ctas->header['variant']);
        $this->assertFalse($ctas->heroSecondary['external']);
        $this->assertNull($ctas->heroNote);
    }

    public function test_referral_products_lead_with_a_consultation_and_try_through_go(): void
    {
        $this->product(['sales_model' => 'referral', 'referral_url' => 'https://vendor.example.com/ref']);

        $page = $this->model();
        $ctas = $page->ctas;

        $this->assertSame(__('ui.cta.consultation', [], 'en'), $ctas->heroPrimary['label']);
        $this->assertStringContainsString('type=consultation&source=product_hero&', $ctas->heroPrimary['href']);
        $this->assertStringEndsWith('/en/go/demo-product', $ctas->heroSecondary['href']);
        $this->assertTrue($ctas->heroSecondary['external']);
        $this->assertSame(__('catalog.product.vendor_site_note', [], 'en'), $ctas->heroNote);
        $this->assertStringEndsWith('/en/go/demo-product', $ctas->stickySecondary['href']);
        $this->assertSame(__('ui.cta.consultation_short', [], 'en'), $ctas->stickyPrimary['label']);
        $this->assertNotContains('implementation', array_column($page->sections, 'key'));

        $this->page()->assertSee('rel="sponsored nofollow noopener"', false);
    }

    public function test_a_referral_product_with_an_unsafe_link_offers_no_try(): void
    {
        $this->product(['sales_model' => 'referral', 'referral_url' => 'javascript:alert(1)']);

        $ctas = $this->model()->ctas;

        $this->assertNull($ctas->heroSecondary);
        $this->assertNull($ctas->stickySecondary);
        $this->assertNull($ctas->heroNote);
        $this->page()->assertDontSee('alert(1)', false)->assertDontSee('/go/');
    }

    public function test_description_renders_markdown(): void
    {
        $this->product(['description' => ['en' => "Intro\n\n- One\n- **Two**"]]);

        $this->page()->assertOk()
            ->assertSee('<li>One</li>', false)
            ->assertSee('<strong>Two</strong>', false);
    }

    public function test_description_strips_scripts_html_and_unsafe_links(): void
    {
        $text = "Safe text\n\n<script>alert('x')</script>\n\n<img src=x onerror=alert(1)>\n\n"
            ."[bad](javascript:alert(2)) [mixed](JaVaScRiPt:alert(3)) [ent](javascript&colon;alert(4)) [good](https://example.com/ok)\n\n<b onclick=\"alert(5)\">inline</b>";

        $this->product(['description' => ['en' => $text]]);

        $response = $this->page()->assertOk()
            ->assertSee('Safe text')
            ->assertSee('href="https://example.com/ok"', false);

        $html = (string) $response->viewData('page')->description;

        foreach (['<script', '<img', 'onerror', 'onclick', 'javascript', 'JaVaScRiPt', 'alert', '<b '] as $forbidden) {
            $this->assertStringNotContainsStringIgnoringCase($forbidden, $html);
        }

        $response->assertDontSee('alert(', false)->assertDontSee('onerror', false)->assertDontSee('javascript', false);
    }

    public function test_a_description_with_nothing_safe_left_has_no_section(): void
    {
        $this->product(['description' => ['en' => '<script>alert(1)</script>']]);

        $this->assertNotContains('overview', array_column($this->model()->sections, 'key'));
    }

    public function test_markdown_headings_are_demoted_and_images_removed(): void
    {
        $html = SafeMarkdown::toHtml("# Title\n\n## Part\n\n![x](https://example.com/p.gif)\n\nText")->toHtml();

        $this->assertStringContainsString('<h3>Title</h3>', $html);
        $this->assertStringContainsString('<h4>Part</h4>', $html);
        $this->assertStringNotContainsString('<h1', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertNull(SafeMarkdown::toHtml('![x](https://example.com/p.gif)'));
        $this->assertStringContainsString('<h3>Part</h3>', SafeMarkdown::toHtml('## Part')->toHtml());
    }

    public function test_safe_markdown_helper(): void
    {
        $this->assertNull(SafeMarkdown::toHtml(null));
        $this->assertNull(SafeMarkdown::toHtml("  \n "));
        $this->assertNull(SafeMarkdown::toText('<div>only html</div>'));
        $this->assertSame('One & two', SafeMarkdown::toText("**One** &amp;\n\ntwo"));
    }

    public function test_canonical_and_hreflang_are_clean(): void
    {
        $this->product();

        $response = $this->get('/ru/products/demo-product?utm_source=x')->assertOk();

        $response->assertSee('<link rel="canonical" href="'.url('/ru/products/demo-product').'">', false);

        foreach (['uz', 'ru', 'en'] as $locale) {
            $response->assertSee('<link rel="alternate" hreflang="'.$locale.'" href="'.url('/'.$locale.'/products/demo-product').'">', false);
        }

        $response->assertSee('<link rel="alternate" hreflang="x-default" href="'.url('/uz/products/demo-product').'">', false);
        $response->assertDontSee('utm_source', false);
        $response->assertDontSee('name="robots"', false);
    }

    public function test_meta_fields_are_used_first(): void
    {
        $this->product([
            'meta_title' => ['en' => 'Meta title here'],
            'meta_description' => ['en' => 'Meta description here'],
            'tagline' => ['en' => 'Tagline here'],
        ]);

        $this->page()->assertOk()
            ->assertSee('<title>Meta title here | RSG SOFT</title>', false)
            ->assertSee('<meta name="description" content="Meta description here">', false);
    }

    public function test_meta_falls_back_to_name_tagline_then_description(): void
    {
        $this->product(['meta_title' => null, 'meta_description' => null, 'tagline' => ['en' => 'Tagline here']]);

        $this->page()->assertOk()
            ->assertSee('<title>Demo Product | RSG SOFT</title>', false)
            ->assertSee('<meta name="description" content="Tagline here">', false);

        Product::factory()->create([
            'slug' => 'no-tagline', 'meta_description' => null, 'tagline' => null, 'description' => ['en' => '**Bold** start of the text'],
        ]);

        $this->page('no-tagline')->assertSee('<meta name="description" content="Bold start of the text">', false);
    }

    public function test_structured_data_is_not_printed_yet(): void
    {
        $this->product();

        $this->page()->assertDontSee('application/ld+json', false);
    }

    public function test_text_missing_in_the_locale_falls_back_and_says_its_language(): void
    {
        $this->product(['tagline' => ['ru' => 'Только русский'], 'description' => ['ru' => 'Описание']]);

        $page = $this->model();

        $this->assertSame('Только русский', $page->tagline);
        $this->assertSame('ru', $page->taglineLocale);
        $this->assertSame('ru', $page->descriptionLocale);
    }

    public function test_gallery_keeps_order_and_always_has_alt_text(): void
    {
        Storage::fake('public');
        $product = $this->product();
        ProductImage::factory()->create(['product_id' => $product->id, 'path' => 'p/b.png', 'alt' => null, 'sort_order' => 2]);
        ProductImage::factory()->create(['product_id' => $product->id, 'path' => 'p/a.png', 'alt' => ['en' => 'Main screen'], 'sort_order' => 1]);

        $gallery = $this->model()->gallery;

        $this->assertSame(['Main screen', 'Demo Product, 2'], array_column($gallery, 'alt'));
        $this->assertStringContainsString('p/a.png', $gallery[0]['src']);
    }

    public function test_brochure_shows_real_type_and_size(): void
    {
        Storage::fake('public');
        $path = 'products/1/brochure/b.pdf';
        Storage::disk('public')->put($path, str_repeat('x', 2516582));
        $this->product(['brochure' => $path]);

        $brochure = $this->model()->brochure;

        $this->assertSame('PDF', $brochure['type']);
        $this->assertSame('2.4 MB', $brochure['size']);
        $this->assertStringContainsString($path, $brochure['url']);
    }

    public function test_a_brochure_missing_on_the_disk_is_not_linked(): void
    {
        Storage::fake('public');
        $this->product(['brochure' => 'products/1/brochure/gone.pdf']);

        $this->page()->assertOk()->assertDontSee('gone.pdf');
    }

    public function test_video_is_a_link_and_an_unsafe_one_is_dropped(): void
    {
        $this->product(['video_url' => 'https://video.example.com/watch']);
        Product::factory()->create(['slug' => 'bad-video', 'video_url' => 'javascript:alert(1)']);

        $this->page()->assertSee('href="https://video.example.com/watch"', false)->assertDontSee('<iframe', false);
        $this->assertNull($this->model('bad-video')->videoUrl);
        $this->page('bad-video')->assertDontSee('alert(1)', false);
    }

    public function test_vendor_card_shows_the_level_except_referral(): void
    {
        $vendor = Vendor::factory()->create(['partner_level' => PartnerLevel::CertifiedPartner, 'website_url' => 'javascript:alert(1)', 'country' => 'UZ', 'description' => ['en' => '**Rich** text']]);
        $this->product(['vendor_id' => $vendor->id]);

        $card = $this->model()->vendor;

        $this->assertSame(PartnerLevel::CertifiedPartner, $card['badge']['level']);
        $this->assertNull($card['websiteUrl']);
        $this->assertSame('Rich text', $card['description']);
        $this->assertNotSame('', $card['country']);

        $vendor->update(['partner_level' => PartnerLevel::Referral]);

        $this->assertNull($this->model()->vendor['badge']);
    }

    public function test_query_count_does_not_grow_with_the_data(): void
    {
        // The footer's contacts are cached after the first read; warm them so both counts see the same thing.
        app(SiteContacts::class)->phone();

        $small = $this->richProduct('small', 1);
        $large = $this->richProduct('large', 6);

        $this->assertSame($this->queriesFor($small), $this->queriesFor($large));
        $this->assertLessThanOrEqual(12, $this->queriesFor($large));
    }

    private function richProduct(string $slug, int $count): Product
    {
        $product = Product::factory()->create(['slug' => $slug]);

        Edition::factory()->count($count)->exact()->create(['product_id' => $product->id]);
        ProductImage::factory()->count($count)->create(['product_id' => $product->id]);

        $product->industries()->attach(Industry::factory()->count($count)->create());
        $product->integrations()->attach(Integration::factory()->count($count)->create());
        $product->hardwareTypes()->attach(HardwareType::factory()->count($count)->create());

        for ($index = 0; $index < $count; $index++) {
            $this->attachFeature($product, FeatureGroup::factory()->create(), 'Feature '.$index, FeatureValue::Yes);
        }

        return $product;
    }

    private function queriesFor(Product $product): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->page($product->slug)->assertOk();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
