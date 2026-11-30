<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Services\CatalogCache;
use App\Services\SiteContacts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_for_each_locale_with_one_h1_ctas_and_solution_links(): void
    {
        foreach (['uz', 'ru', 'en'] as $locale) {
            $response = $this->get("/{$locale}");
            $response->assertOk();
            $this->assertSame(1, substr_count($response->getContent(), '<h1'));
            $response->assertSee(__('ui.cta.consultation', [], $locale));
            $response->assertSee('href="'.url("/{$locale}/contact").'?source=home_hero"', false);
            $response->assertSee('href="'.url("/{$locale}/contact").'?source=header"', false);
            $response->assertSee('href="'.url("/{$locale}/contact").'?source=sticky"', false);
            $response->assertSee('data-hide-mobile-cta', false);
            $response->assertSee(__('home.hero.title_accent', [], $locale));
            $response->assertSee(__('home.hero.chips.hardware', [], $locale));
            $response->assertSee(__('home.hero.secondary', [], $locale));
            $response->assertSee('<meta name="description"', false);
            foreach (['contact', 'solutions', 'services', 'auto-id'] as $destination) {
                $response->assertSee('href="'.url("/{$locale}/{$destination}").'"', false);
            }
        }
    }

    public function test_diagram_node_labels_are_translated(): void
    {
        $this->get('/ru')->assertSee('>Сканер<', false)->assertSee('>Принтер<', false);
        $this->get('/uz')->assertSee('>Skaner<', false)->assertSee('>Printer<', false);
        $this->get('/en')->assertSee('>Scanner<', false)->assertSee('>1C<', false);
    }

    public function test_diagram_has_no_hard_coded_colors(): void
    {
        $content = $this->get('/en')->getContent();
        $this->assertStringContainsString('viewBox="-4 -4 368 328"', $content);
        $this->assertStringNotContainsString('fill="#', $content);
        $this->assertStringContainsString('class="hero-node"', $content);
    }

    public function test_empty_catalog_hides_featured_and_find_sections_but_keeps_the_rest(): void
    {
        foreach (['uz', 'ru', 'en'] as $locale) {
            $response = $this->get("/{$locale}")->assertOk();
            $response->assertDontSee('id="featured-title"', false)
                ->assertDontSee('id="find-title"', false)
                ->assertDontSee(__('home.featured.title', [], $locale))
                ->assertDontSee(__('home.find.title', [], $locale))
                ->assertSee('id="how-title"', false)
                ->assertSee('id="startup-title"', false)
                ->assertSee('id="request"', false)
                ->assertSee('id="lead-form"', false);
        }
    }

    public function test_what_we_do_has_four_direction_cards(): void
    {
        $content = $this->get('/en')->getContent();

        $this->assertSame(4, preg_match_all('/class="card-tech /', $content));
        $this->assertStringContainsString(__('home.solutions.support_title', [], 'en'), $content);
        $this->assertStringContainsString('>Development<', $content);
    }

    public function test_featured_section_shows_published_featured_products_only(): void
    {
        $shown = Product::factory()->featured()->create(['name' => 'Shown product']);
        Product::factory()->featured()->draft()->create(['name' => 'Draft product']);
        Product::factory()->create(['name' => 'Plain product']);

        $response = $this->get('/en')->assertOk();

        $response->assertSee('id="featured-title"', false)
            ->assertSee('Shown product')
            ->assertSee(route('products.show', ['slug' => $shown->slug]), false)
            ->assertDontSee('Draft product')
            ->assertDontSee('Plain product')
            ->assertSee(__('home.featured.all', [], 'en'));
        $this->assertStringNotContainsString('data-compare-toggle', $response->getContent());
    }

    public function test_a_draft_stays_hidden_even_when_its_id_is_in_a_warm_cache(): void
    {
        $product = Product::factory()->featured()->create(['name' => 'Soon hidden']);
        $this->get('/en')->assertSee('Soon hidden');

        $product->forceFill(['status' => 'draft'])->save();

        $this->get('/en')->assertDontSee('Soon hidden');
    }

    public function test_find_section_lists_categories_with_published_products_and_industries(): void
    {
        $withProducts = Category::factory()->create(['name' => 'Cash desks', 'slug' => 'cash-desks']);
        Category::factory()->create(['name' => 'Empty category', 'slug' => 'empty-category']);
        Product::factory()->create(['category_id' => $withProducts->id]);
        Product::factory()->draft()->create(['category_id' => Category::factory()->create(['name' => 'Only drafts'])->id]);
        Industry::factory()->create(['name' => 'Pharmacies', 'slug' => 'pharmacies']);

        $response = $this->get('/en')->assertOk();

        $response->assertSee('id="find-title"', false)
            ->assertSee('href="'.route('solutions.category', ['category' => 'cash-desks']).'"', false)
            ->assertSee('Cash desks')
            ->assertDontSee('Empty category')
            ->assertDontSee('Only drafts')
            ->assertSee('href="'.route('solutions.index', ['industry' => 'pharmacies']).'"', false)
            ->assertSee('Pharmacies');
    }

    public function test_auto_id_section_lists_hardware_types_from_the_database(): void
    {
        HardwareType::factory()->create(['name' => 'Barcode scanner', 'slug' => 'barcode-scanner']);

        foreach (['uz', 'ru', 'en'] as $locale) {
            $response = $this->get("/{$locale}")->assertOk();
            $response->assertSee('href="'.url("/{$locale}/auto-id").'#barcode-scanner"', false);
            $response->assertSee(__('home.auto_id.cta', [], $locale));
            $response->assertSee('source=home_auto_id_service', false);
            $response->assertDontSee('source=home_auto_id"', false);
        }
    }

    public function test_home_does_not_claim_to_supply_equipment(): void
    {
        $text = strtolower(strip_tags($this->get('/en')->assertOk()->getContent()));

        $this->assertDoesNotMatchRegularExpression('/\b(supply|pick hardware|software and hardware)\b/', $text);
        $this->assertStringContainsString('set up, repair and integrate', $text);
    }

    public function test_new_ctas_are_lead_links_with_a_source(): void
    {
        $content = $this->get('/en')->getContent();

        foreach (['home_how', 'home_start', 'home_startup', 'home_auto_id_service'] as $source) {
            $this->assertStringContainsString('source='.$source, $content);
        }
        $this->assertStringContainsString('type=startup_pilot', $content);
    }

    public function test_lead_form_section_is_anchored_and_posts_to_the_lead_endpoint(): void
    {
        SiteSetting::factory()->create();

        foreach (['uz', 'ru', 'en'] as $locale) {
            $this->get("/{$locale}")
                ->assertSee('<section id="request"', false)
                ->assertSee('action="'.route('leads.store', ['locale' => $locale]).'"', false)
                ->assertSee(__('lead_form.contacts.title', [], $locale));
        }
    }

    public function test_partner_trust_and_faq_sections_are_not_rendered(): void
    {
        // The lead form's optional fields are the only <details> on the page; a FAQ would add others.
        $content = str_replace('<details data-lead-more', '', $this->get('/en')->getContent());

        foreach (['id="trust"', 'id="faq"', 'id="partners"', '<details'] as $needle) {
            $this->assertStringNotContainsString($needle, $content);
        }
    }

    public function test_startup_teaser_lists_projects_without_status_labels(): void
    {
        $content = $this->get('/en')->getContent();

        foreach (['RSG Hub', 'RSG Connect', 'RSG Guard', 'RSG Insight'] as $project) {
            $this->assertStringContainsString($project, $content);
        }
        foreach (['idea', 'in_development', 'live'] as $status) {
            $this->assertStringNotContainsString('>'.__('ui.status.'.$status, [], 'en').'<', $content);
        }
    }

    public function test_query_count_does_not_grow_with_the_catalog(): void
    {
        // The footer's contacts are cached after the first read; warm them so both counts see the same thing.
        app(SiteContacts::class)->phone();

        Product::factory()->featured()->create();
        HardwareType::factory()->create();
        Industry::factory()->create();
        $small = $this->countQueries(fn () => $this->get('/en')->assertOk());

        Product::factory()->featured()->count(5)->create();
        HardwareType::factory()->count(4)->create();
        Industry::factory()->count(4)->create();
        Category::factory()->count(4)->create();
        app(CatalogCache::class)->invalidate();

        $this->assertSame($small, $this->countQueries(fn () => $this->get('/en')->assertOk()));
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

    public function test_ui_lang_keys_match_across_locales(): void
    {
        $keys = fn (string $locale): array => array_keys(Arr::dot(require lang_path("{$locale}/ui.php")));
        $en = $keys('en');
        sort($en);
        foreach (['uz', 'ru'] as $locale) {
            $other = $keys($locale);
            sort($other);
            $this->assertSame($en, $other);
        }
    }

    public function test_home_lang_keys_match_across_locales(): void
    {
        $keys = fn (string $locale): array => array_keys(Arr::dot(require lang_path("{$locale}/home.php")));
        $en = $keys('en');
        sort($en);
        foreach (['uz', 'ru'] as $locale) {
            $other = $keys($locale);
            sort($other);
            $this->assertSame($en, $other);
        }
    }
}
