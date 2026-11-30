<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_opens_without_a_query_in_every_locale(): void
    {
        foreach (['uz', 'ru', 'en'] as $locale) {
            $response = $this->get("/{$locale}/search")->assertOk();

            $response->assertSee('<meta name="robots" content="noindex, follow">', false)
                ->assertSee('id="search-page-q"', false);
            $this->assertSame(1, substr_count($response->getContent(), '<h1'));
        }
    }

    public function test_it_finds_cyrillic_text_inside_translations_in_any_letter_case(): void
    {
        Product::factory()->create(['name' => 'MoySklad', 'slug' => 'moysklad', 'tagline' => ['ru' => 'Облачный учёт склада', 'en' => 'Cloud stock']]);

        $this->get('/ru/search?q='.urlencode('ОБЛАЧНЫЙ склад'))->assertOk()
            ->assertSee('MoySklad')
            ->assertSee('href="'.url('/ru/products/moysklad').'"', false);
    }

    public function test_it_searches_the_current_locale_only(): void
    {
        Product::factory()->create(['name' => 'Acme', 'slug' => 'acme', 'tagline' => ['ru' => 'Облачный учёт', 'en' => 'Cloud stock'], 'description' => ['ru' => 'Текст', 'en' => 'Text']]);

        $this->get('/en/search?q='.urlencode('Облачный'))->assertOk()->assertDontSee('href="'.url('/en/products/acme').'"', false);
    }

    public function test_hidden_products_never_show(): void
    {
        Product::factory()->create(['name' => 'Secret Draft', 'slug' => 'secret-draft', 'status' => ProductStatus::Draft]);
        Product::factory()->create(['name' => 'Secret Archived', 'slug' => 'secret-archived', 'status' => ProductStatus::Archived]);
        Product::factory()->create([
            'name' => 'Secret Vendor Off', 'slug' => 'secret-vendor-off', 'vendor_id' => Vendor::factory()->create(['is_active' => false])->id,
        ]);

        $this->get('/en/search?q=Secret')->assertOk()
            ->assertDontSee('Secret Draft')
            ->assertDontSee('Secret Archived')
            ->assertDontSee('Secret Vendor Off');
    }

    public function test_it_finds_vendors_categories_and_static_pages(): void
    {
        Vendor::factory()->create(['name' => 'Zebra Works', 'slug' => 'zebra-works']);
        Category::factory()->create(['name' => ['en' => 'Zebra tools', 'ru' => 'Zebra', 'uz' => 'Zebra'], 'slug' => 'zebra-tools']);

        $this->get('/en/search?q=zebra')->assertOk()
            ->assertSee('href="'.url('/en/vendors/zebra-works').'"', false)
            ->assertSee('href="'.url('/en/solutions/zebra-tools').'"', false);

        $this->get('/en/search?q=barcode')->assertOk()->assertSee('href="'.url('/en/auto-id').'"', false);
    }

    public function test_placeholder_text_is_not_searchable(): void
    {
        $this->get('/en/search?q=PLACEHOLDER')->assertOk()->assertSee(__('ui.search.none_title', [], 'en'));
    }

    public function test_empty_result_offers_a_consultation(): void
    {
        $this->get('/en/search?q=nothing-like-this')->assertOk()
            ->assertSee(__('ui.search.none_title', [], 'en'))
            ->assertSee('source=search_empty', false);
    }

    public function test_short_and_malformed_queries_are_safe(): void
    {
        $this->get('/en/search?q=a')->assertOk()->assertSee(__('ui.search.min_length', ['min' => 2], 'en'));
        $this->get('/en/search?q[]=x')->assertOk();
        $this->get('/en/search?q='.str_repeat('x', 500))->assertOk();
    }

    public function test_query_is_escaped(): void
    {
        $this->get('/en/search?q='.urlencode('"><script>alert(1)</script>'))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_header_links_to_search_and_mobile_menu_has_the_field(): void
    {
        $this->get('/en/contact')->assertOk()
            ->assertSee('href="'.url('/en/search').'"', false)
            ->assertSee('id="mobile-search-q"', false);
    }
}
