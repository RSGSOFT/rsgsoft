<?php

namespace Tests\Feature;

use App\Actions\Admin\Catalog\SaveProduct;
use App\Enums\BusinessSize;
use App\Enums\Currency;
use App\Enums\Deployment;
use App\Enums\EditionPriceDisplay;
use App\Enums\FeatureValue;
use App\Enums\LicenseType;
use App\Enums\Platform;
use App\Enums\PricePeriod;
use App\Enums\PriceTagType;
use App\Enums\ProductPriceDisplay;
use App\Enums\ProductStatus;
use App\Livewire\Admin\Products\ProductEdit;
use App\Livewire\Admin\Products\ProductIndex;
use App\Models\Category;
use App\Models\Edition;
use App\Models\Feature;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Integration;
use App\Models\Lead;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Models\Vendor;
use App\Services\PriceTag;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class AdminProductsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    // ---- List ----

    public function test_list_renders_products_with_labels_and_missing_languages(): void
    {
        Product::factory()->comingSoon()->featured()->create([
            'name' => 'Alpha Retail',
            'tagline' => ['uz' => 'Shior', 'en' => 'Tagline'],
            'description' => ['uz' => 'Tavsif', 'ru' => 'Описание', 'en' => 'Description'],
        ]);

        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSeeLivewire(ProductIndex::class)
            ->assertSee('Alpha Retail')
            ->assertSee(ProductStatus::ComingSoon->label())
            ->assertSee(__('admin.products.featured_badge'))
            ->assertSee('data-missing-locales="ru"', false);
    }

    public function test_search_matches_name_and_slug(): void
    {
        Product::factory()->create(['name' => 'Alpha Retail', 'slug' => 'alpha-retail']);
        Product::factory()->create(['name' => 'Beta Warehouse', 'slug' => 'beta-wms']);

        Livewire::test(ProductIndex::class)
            ->set('search', 'alpha')
            ->assertSee('Alpha Retail')
            ->assertDontSee('Beta Warehouse')
            ->set('search', 'beta-wms')
            ->assertSee('Beta Warehouse')
            ->assertDontSee('Alpha Retail');
    }

    public function test_filters_by_status_vendor_category_featured_and_deployment(): void
    {
        $vendor = Vendor::factory()->create();
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);

        Product::factory()->for($vendor)->for($child)->featured()->create(['name' => 'Cloud Child', 'deployment' => [Deployment::Cloud]]);
        Product::factory()->draft()->create(['name' => 'Draft Onprem', 'deployment' => [Deployment::OnPremise]]);

        Livewire::test(ProductIndex::class)
            ->set('status', 'draft')
            ->assertSee('Draft Onprem')
            ->assertDontSee('Cloud Child')
            ->set('status', '')
            ->set('vendor', (string) $vendor->id)
            ->assertSee('Cloud Child')
            ->assertDontSee('Draft Onprem')
            ->set('vendor', '')
            ->set('category', (string) $parent->id)
            ->assertSee('Cloud Child')
            ->assertDontSee('Draft Onprem')
            ->set('category', '')
            ->set('featured', '0')
            ->assertSee('Draft Onprem')
            ->assertDontSee('Cloud Child')
            ->set('featured', '')
            ->set('deployment', 'cloud')
            ->assertSee('Cloud Child')
            ->assertDontSee('Draft Onprem')
            ->set('deployment', 'mars')
            ->assertSee('Cloud Child')
            ->assertSee('Draft Onprem');
    }

    public function test_default_sort_is_sort_order_then_name(): void
    {
        Product::factory()->create(['name' => 'Zeta', 'sort_order' => 1]);
        Product::factory()->create(['name' => 'Beta', 'sort_order' => 2]);
        Product::factory()->create(['name' => 'Alpha', 'sort_order' => 2]);

        Livewire::test(ProductIndex::class)
            ->assertSeeInOrder(['Zeta', 'Alpha', 'Beta'])
            ->set('sort', 'name')
            ->assertSeeInOrder(['Alpha', 'Beta', 'Zeta']);
    }

    public function test_delete_is_a_soft_delete_and_can_be_restored(): void
    {
        $product = Product::factory()->create(['name' => 'Soon Gone']);

        Livewire::test(ProductIndex::class)
            ->call('confirmDelete', $product->id)
            ->assertSee('data-delete-dialog', false)
            ->assertSee(__('admin.products.delete_text', ['name' => 'Soon Gone']))
            ->assertDontSee('data-delete-leads-warning', false)
            ->call('deleteConfirmed')
            ->assertSee(__('admin.common.deleted'))
            ->assertDontSee('Soon Gone');

        $this->assertSoftDeleted($product);

        Livewire::test(ProductIndex::class)
            ->set('trashed', 'only')
            ->assertSee('Soon Gone')
            ->assertSee('data-restore-button', false)
            ->call('restore', $product->id)
            ->assertSee(__('admin.products.restored', ['name' => 'Soon Gone']));

        $this->assertNotSoftDeleted($product);
    }

    public function test_delete_warns_about_leads_and_keeps_them_linked(): void
    {
        $product = Product::factory()->create();
        $lead = Lead::factory()->create(['product_id' => $product->id]);

        Livewire::test(ProductIndex::class)
            ->call('confirmDelete', $product->id)
            ->assertSee(__('admin.products.delete_leads_warning', ['count' => 1]))
            ->call('deleteConfirmed')
            ->assertSet('flashType', 'success');

        $this->assertSoftDeleted($product);
        $this->assertSame($product->id, $lead->refresh()->product_id);
    }

    public function test_soft_delete_keeps_files_and_force_delete_removes_them(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        $image = UploadedFile::fake()->image('a.png')->store('products/'.$product->id.'/images', 'public');
        $brochure = UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')->store('products/'.$product->id.'/brochure', 'public');
        ProductImage::factory()->for($product)->create(['path' => $image]);
        $product->update(['brochure' => $brochure]);

        $product->delete();
        Storage::disk('public')->assertExists([$image, $brochure]);

        $product->forceDelete();
        Storage::disk('public')->assertMissing([$image, $brochure]);
        $this->assertSame(0, ProductImage::query()->count());
    }

    public function test_restore_of_an_active_product_is_404(): void
    {
        $product = Product::factory()->create();

        Livewire::test(ProductIndex::class)
            ->call('restore', $product->id)
            ->assertNotFound();
    }

    // ---- Create and main fields ----

    public function test_admin_can_create_a_product_with_relations(): void
    {
        $vendor = Vendor::factory()->create();
        $category = Category::factory()->create();
        $industry = Industry::factory()->create();
        $integration = Integration::factory()->create();
        $hardware = HardwareType::factory()->create();

        Livewire::test(ProductEdit::class)
            ->set('form.name', 'Demo Product')
            ->assertSet('form.slug', 'demo-product')
            ->set('form.vendor_id', (string) $vendor->id)
            ->set('form.category_id', (string) $category->id)
            ->set('form.status', 'active')
            ->set('form.tagline.uz', 'Qisqa shior')
            ->set('form.description.en', 'Plain description')
            ->set('form.deployment', ['hybrid', 'cloud'])
            ->set('form.platforms', ['web'])
            ->set('form.business_sizes', ['small'])
            ->set('form.ui_languages', ['ru', 'uz'])
            ->set('form.ui_languages_other', 'KK, tg')
            ->set('form.is_featured', true)
            ->set('form.sort_order', '7')
            ->set('form.published_at', '2026-11-10T09:30')
            ->set('form.website_url', 'https://example.com')
            ->set('form.meta_title.uz', 'Meta')
            ->set('form.industryIds', [(string) $industry->id])
            ->set('form.integrationIds', [(string) $integration->id])
            ->set('form.integrationNotes.'.$integration->id.'.note.ru', 'Через API')
            ->set('form.hardwareTypeIds', [(string) $hardware->id])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.products.index'));

        $product = Product::query()->sole();

        $this->assertSame('demo-product', $product->slug);
        $this->assertSame($vendor->id, $product->vendor_id);
        $this->assertSame(ProductStatus::Active, $product->status);
        $this->assertSame(['uz' => 'Qisqa shior'], $product->getTranslations('tagline'));
        $this->assertSame([Deployment::Cloud, Deployment::Hybrid], $product->deployment->all());
        $this->assertSame([Platform::Web], $product->platforms->all());
        $this->assertSame([BusinessSize::Small], $product->business_sizes->all());
        $this->assertSame(['uz', 'ru', 'kk', 'tg'], $product->ui_languages);
        $this->assertTrue($product->is_featured);
        $this->assertSame(7, $product->sort_order);
        $this->assertSame('2026-11-10 09:30', $product->published_at->format('Y-m-d H:i'));
        $this->assertSame(ProductPriceDisplay::OnRequest, $product->price_display);
        $this->assertSame([$industry->id], $product->industries->pluck('id')->all());
        $this->assertSame(['ru' => 'Через API'], $product->integrations->sole()->pivot->getTranslations('note'));
        $this->assertSame([], $product->hardwareTypes->sole()->pivot->getTranslations('note'));
        $this->assertSame(__('admin.common.saved'), session('admin.status'));
    }

    public function test_required_fields_and_enums_are_validated(): void
    {
        Livewire::test(ProductEdit::class)
            ->call('save')
            ->assertHasErrors([
                'form.name' => 'required',
                'form.slug' => 'required',
                'form.vendor_id' => 'required',
                'form.category_id' => 'required',
            ])
            ->assertDispatched('product-form-invalid', tab: 'main')
            ->assertSee(__('admin.common.errors_summary'));

        $this->validForm()
            ->set('form.status', 'published')
            ->set('form.price_display', 'exact')
            ->set('form.currency', 'EUR')
            ->set('form.deployment', ['cloud', 'satellite'])
            ->set('form.ui_languages', ['de'])
            ->set('form.ui_languages_other', 'english!')
            ->set('form.vendor_id', '999999')
            ->set('form.video_url', 'javascript:alert(1)')
            ->call('save')
            ->assertHasErrors([
                'form.status', 'form.price_display', 'form.currency', 'form.deployment.1',
                'form.ui_languages.0', 'form.ui_languages_other', 'form.vendor_id', 'form.video_url',
            ]);

        $this->assertSame(0, Product::query()->count());
    }

    public function test_tagline_is_limited_to_120_characters(): void
    {
        $this->validForm()
            ->set('form.tagline.ru', str_repeat('я', 121))
            ->call('save')
            ->assertHasErrors(['form.tagline.ru' => 'max'])
            ->assertSee('data-tab-error', false);

        $this->validForm()
            ->set('form.tagline.ru', str_repeat('я', 120))
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_slug_must_be_unique_including_deleted_products(): void
    {
        Product::factory()->create(['slug' => 'taken'])->delete();

        $this->validForm()
            ->set('form.slug', 'taken')
            ->call('save')
            ->assertHasErrors(['form.slug' => 'unique']);

        $this->validForm()
            ->set('form.slug', 'Bad Slug')
            ->call('save')
            ->assertHasErrors(['form.slug' => 'regex']);
    }

    public function test_inactive_category_is_rejected_but_a_current_one_is_kept_on_edit(): void
    {
        $inactive = Category::factory()->create(['is_active' => false]);

        $this->validForm()
            ->set('form.category_id', (string) $inactive->id)
            ->call('save')
            ->assertHasErrors(['form.category_id']);

        $product = Product::factory()->for($inactive)->create();

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_product_in_a_sub_category_can_be_saved(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);

        $this->validForm()
            ->set('form.category_id', (string) $child->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($child->id, Product::query()->sole()->category_id);
    }

    public function test_edit_keeps_the_slug_and_updates_fields(): void
    {
        $product = Product::factory()->create(['name' => 'Old Name', 'slug' => 'old-name']);

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->assertSet('form.name', 'Old Name')
            ->assertSet('form.suggestSlug', false)
            ->set('form.name', 'New Name')
            ->assertSet('form.slug', 'old-name')
            ->set('form.status', 'archived')
            ->call('save')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertSame('New Name', $product->name);
        $this->assertSame('old-name', $product->slug);
        $this->assertSame(ProductStatus::Archived, $product->status);
    }

    public function test_deleted_product_cannot_be_edited(): void
    {
        $product = Product::factory()->create();
        $product->delete();

        $this->get(route('admin.products.edit', $product))->assertNotFound();
    }

    // ---- Product price ----

    public function test_product_from_price_needs_a_positive_price_and_a_period(): void
    {
        $this->validForm()
            ->set('form.price_display', 'from_price')
            ->set('form.price_from', '0')
            ->call('save')
            ->assertHasErrors(['form.price_from' => 'gt', 'form.price_period' => 'required'])
            ->assertDispatched('product-form-invalid', tab: 'pricing');

        $this->validForm()
            ->set('form.price_display', 'from_price')
            ->set('form.price_from', '-5')
            ->set('form.price_period', 'month')
            ->call('save')
            ->assertHasErrors(['form.price_from']);

        $this->validForm()
            ->set('form.price_display', 'from_price')
            ->set('form.price_from', '1200000')
            ->set('form.price_period', 'month')
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::query()->sole();
        $this->assertSame('1200000.00', $product->price_from);
        $this->assertSame(PricePeriod::Month, $product->price_period);
    }

    public function test_price_fields_are_cleared_when_the_price_is_not_shown(): void
    {
        $product = Product::factory()->fromPrice('500000')->create();

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->assertSet('form.price_from', '500000')
            ->set('form.price_display', 'on_request')
            ->set('form.price_from', 'not a number')
            ->call('save')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertSame(ProductPriceDisplay::OnRequest, $product->price_display);
        $this->assertNull($product->price_from);
        $this->assertNull($product->price_period);
    }

    public function test_price_preview_for_priced_free_on_request_and_coming_soon(): void
    {
        $component = $this->validForm()
            ->set('form.price_display', 'from_price')
            ->set('form.price_from', '1200000')
            ->set('form.price_period', 'month');

        $priced = (new PriceTag(PriceTagType::From, '1200000', Currency::Uzs, PricePeriod::Month))->text();
        $component->assertViewHas('productPrice', fn (array $preview) => $preview['text'] === $priced)
            ->assertSee($priced);

        $component->set('form.price_from', '')
            ->assertViewHas('productPrice', fn (array $preview) => $preview['text'] === __('price.on_request') && $preview['hint'] === __('admin.products.price_missing'));

        $component->set('form.price_display', 'on_request')
            ->assertViewHas('productPrice', fn (array $preview) => $preview['text'] === __('price.on_request') && $preview['hint'] === null);

        $component->set('form.price_display', 'hidden')
            ->assertViewHas('productPrice', fn (array $preview) => $preview['text'] === __('admin.products.price_hidden'));

        $component->call('addEdition')
            ->set('form.editions.0.license_type', 'free')
            ->assertViewHas('editionPrices', fn (array $prices) => $prices[0]['text'] === __('price.free'))
            ->call('addEdition')
            ->set('form.editions.1.price_display', 'exact')
            ->set('form.editions.1.price', '99.5')
            ->set('form.editions.1.currency', 'USD')
            ->set('form.editions.1.price_period', 'year')
            ->assertViewHas('editionPrices', fn (array $prices) => $prices[1]['text'] === (new PriceTag(PriceTagType::Exact, '99.5', Currency::Usd, PricePeriod::Year))->text())
            ->call('addEdition')
            ->assertViewHas('editionPrices', fn (array $prices) => $prices[2]['text'] === __('price.on_request'));

        $component->set('form.status', 'coming_soon')
            ->assertViewHas('productPrice', fn (array $preview) => $preview['hint'] === __('admin.products.price_hidden_coming_soon'))
            ->assertViewHas('editionPrices', fn (array $prices) => collect($prices)->every(fn (array $price) => $price['text'] === __('admin.products.price_hidden')));
    }

    // ---- Relations ----

    public function test_pivots_sync_when_items_are_added_and_removed(): void
    {
        [$keptIndustry, $removedIndustry, $addedIndustry] = Industry::factory()->count(3)->create();
        [$keptIntegration, $removedIntegration] = Integration::factory()->count(2)->create();
        $hardware = HardwareType::factory()->create();

        $product = Product::factory()->create();
        $product->industries()->attach([$keptIndustry->id, $removedIndustry->id]);
        $product->integrations()->attach($keptIntegration, ['note' => ['en' => 'Old note']]);
        $product->integrations()->attach($removedIntegration);
        $product->hardwareTypes()->attach($hardware, ['note' => ['uz' => 'Modellar']]);

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->assertSet('form.integrationNotes.'.$keptIntegration->id.'.note.en', 'Old note')
            ->set('form.industryIds', [(string) $keptIndustry->id, (string) $addedIndustry->id])
            ->set('form.integrationIds', [(string) $keptIntegration->id])
            ->set('form.integrationNotes.'.$keptIntegration->id.'.note.en', 'New note')
            ->set('form.hardwareTypeIds', [])
            ->call('save')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertEqualsCanonicalizing([$keptIndustry->id, $addedIndustry->id], $product->industries->pluck('id')->all());
        $this->assertSame([$keptIntegration->id], $product->integrations->pluck('id')->all());
        $this->assertSame(['en' => 'New note'], $product->integrations->sole()->pivot->getTranslations('note'));
        $this->assertCount(0, $product->hardwareTypes);
    }

    public function test_unknown_relation_ids_are_rejected(): void
    {
        $this->validForm()
            ->set('form.industryIds', ['999999'])
            ->set('form.integrationIds', ['abc'])
            ->call('save')
            ->assertHasErrors(['form.industryIds.0', 'form.integrationIds.0'])
            ->assertDispatched('product-form-invalid', tab: 'relations');
    }

    // ---- Editions ----

    public function test_editions_can_be_added_edited_removed_and_reordered(): void
    {
        $product = Product::factory()->create();
        $first = Edition::factory()->for($product)->create(['name' => 'Start', 'slug' => 'start', 'sort_order' => 0]);
        $second = Edition::factory()->for($product)->create(['name' => 'Business', 'slug' => 'business', 'sort_order' => 1]);
        $removed = Edition::factory()->for($product)->create(['name' => 'Old', 'slug' => 'old', 'sort_order' => 2]);

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->assertSet('form.editions.0.id', $first->id)
            ->call('removeEdition', 2)
            ->call('moveEdition', 1, -1)
            ->assertSet('form.editions.0.id', $second->id)
            ->set('form.editions.0.name', 'Business Plus')
            ->set('form.editions.0.includes.en', "Line one\n\n  Line two  ")
            ->set('form.editions.0.limits.users', '10')
            ->set('form.editions.0.limits.stores', '')
            ->set('form.editions.0.is_recommended', true)
            ->call('addEdition')
            ->set('form.editions.2.name', 'Enterprise Max')
            ->call('save')
            ->assertHasNoErrors();

        $editions = $product->refresh()->editions;

        $this->assertSame(['Business Plus', 'Start', 'Enterprise Max'], $editions->pluck('name')->all());
        $this->assertSame([0, 1, 2], $editions->pluck('sort_order')->all());
        $this->assertSame($second->id, $editions[0]->id);
        $this->assertSame('business', $editions[0]->slug);
        $this->assertSame(['Line one', 'Line two'], $editions[0]->getTranslation('includes', 'en'));
        $this->assertSame(10, $editions[0]->limit('users'));
        $this->assertNull($editions[0]->limit('stores'));
        $this->assertTrue($editions[0]->is_recommended);
        $this->assertSame('enterprise-max', $editions[2]->slug);
        $this->assertModelMissing($removed);
    }

    public function test_removing_an_edition_keeps_its_leads_without_the_edition_link(): void
    {
        $product = Product::factory()->create();
        $edition = Edition::factory()->for($product)->create();
        $lead = Lead::factory()->create(['product_id' => $product->id, 'edition_id' => $edition->id]);

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->assertSee(__('admin.products.edition_has_leads', ['count' => 1]))
            ->call('removeEdition', 0)
            ->call('save')
            ->assertHasNoErrors();

        $lead->refresh();
        $this->assertNull($lead->edition_id);
        $this->assertSame($product->id, $lead->product_id);
    }

    public function test_two_editions_can_swap_slugs(): void
    {
        $product = Product::factory()->create();
        Edition::factory()->for($product)->create(['slug' => 'one', 'sort_order' => 0]);
        Edition::factory()->for($product)->create(['slug' => 'two', 'sort_order' => 1]);

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->set('form.editions.0.slug', 'two')
            ->set('form.editions.1.slug', 'one')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['two', 'one'], $product->refresh()->editions->pluck('slug')->all());
    }

    public function test_edition_price_rules(): void
    {
        $component = $this->validForm()
            ->call('addEdition')
            ->set('form.editions.0.name', 'Start')
            ->set('form.editions.0.price_display', 'exact')
            ->set('form.editions.0.price', '0')
            ->call('save')
            ->assertHasErrors(['form.editions.0.price' => 'gt', 'form.editions.0.price_period' => 'required'])
            ->assertDispatched('product-form-invalid', tab: 'pricing');

        $component->set('form.editions.0.price', '')
            ->call('save')
            ->assertHasErrors(['form.editions.0.price' => 'required']);

        $component->set('form.editions.0.price', '1.234')
            ->set('form.editions.0.price_period', 'month')
            ->call('save')
            ->assertHasErrors(['form.editions.0.price' => 'decimal']);

        $component->set('form.editions.0.license_type', 'lifetime')
            ->set('form.editions.0.price_display', 'hidden')
            ->call('save')
            ->assertHasErrors(['form.editions.0.license_type', 'form.editions.0.price_display']);

        $this->assertSame(0, Product::query()->count());
    }

    public function test_free_and_on_request_editions_store_no_price(): void
    {
        $this->validForm()
            ->call('addEdition')
            ->set('form.editions.0.name', 'Free')
            ->set('form.editions.0.license_type', 'free')
            ->set('form.editions.0.price_display', 'exact')
            ->set('form.editions.0.price', '-1')
            ->set('form.editions.0.price_period', 'month')
            ->call('addEdition')
            ->set('form.editions.1.name', 'Ask')
            ->set('form.editions.1.price', '500')
            ->call('addEdition')
            ->set('form.editions.2.name', 'Paid')
            ->set('form.editions.2.license_type', 'perpetual')
            ->set('form.editions.2.price_display', 'from_price')
            ->set('form.editions.2.price', '2500000')
            ->set('form.editions.2.price_period', 'one_time')
            ->call('save')
            ->assertHasNoErrors();

        [$free, $ask, $paid] = Product::query()->sole()->editions->all();

        $this->assertSame(LicenseType::Free, $free->license_type);
        $this->assertSame(EditionPriceDisplay::OnRequest, $free->price_display);
        $this->assertNull($free->price);
        $this->assertNull($free->price_period);
        $this->assertNull($ask->price);
        $this->assertSame('2500000.00', $paid->price);
        $this->assertSame(PricePeriod::OneTime, $paid->price_period);
    }

    public function test_edition_slugs_must_be_distinct_and_ids_must_belong_to_the_product(): void
    {
        $this->validForm()
            ->call('addEdition')
            ->set('form.editions.0.name', 'Start')
            ->call('addEdition')
            ->set('form.editions.1.name', 'START')
            ->call('save')
            ->assertHasErrors(['form.editions.0.slug' => 'distinct', 'form.editions.1.slug' => 'distinct']);

        $foreign = Edition::factory()->create();
        $product = Product::factory()->create();

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->call('addEdition')
            ->set('form.editions.0.name', 'Hijack')
            ->set('form.editions.0.id', $foreign->id)
            ->call('save')
            ->assertHasErrors(['form.editions.0.id' => 'exists']);

        $this->assertNotSame('Hijack', $foreign->refresh()->name);
    }

    public function test_edition_count_is_limited(): void
    {
        $component = $this->validForm();

        foreach (range(1, 21) as $ignored) {
            $component->call('addEdition');
        }

        $component->assertCount('form.editions', 20)->assertHasErrors(['form.editions']);
    }

    // ---- Features ----

    public function test_feature_values_are_set_and_cleared(): void
    {
        $yes = Feature::factory()->create();
        $addon = Feature::factory()->create();
        $untouched = Feature::factory()->create();
        $product = Product::factory()->create();
        $product->features()->attach($addon, ['value' => FeatureValue::Addon, 'note' => ['en' => 'Paid module']]);

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->assertSet('form.features.'.$addon->id.'.value', 'addon')
            ->assertSet('form.features.'.$untouched->id.'.value', '')
            ->set('form.features.'.$yes->id.'.value', 'yes')
            ->set('form.features.'.$yes->id.'.note.ru', 'Да')
            ->set('form.features.'.$addon->id.'.value', '')
            ->call('save')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertSame([$yes->id], $product->features->pluck('id')->all());
        $this->assertSame(FeatureValue::Yes, $product->features->sole()->pivot->value);
        $this->assertSame(['ru' => 'Да'], $product->features->sole()->pivot->getTranslations('note'));
        $this->assertDatabaseMissing('feature_product', ['product_id' => $product->id, 'feature_id' => $addon->id]);
        $this->assertDatabaseMissing('feature_product', ['product_id' => $product->id, 'feature_id' => $untouched->id]);
    }

    public function test_feature_values_are_validated(): void
    {
        $feature = Feature::factory()->create();

        $this->validForm()
            ->set('form.features.'.$feature->id.'.value', 'maybe')
            ->call('save')
            ->assertHasErrors(['form.features.'.$feature->id.'.value'])
            ->assertDispatched('product-form-invalid', tab: 'features');

        $this->validForm()
            ->set('form.features.999999', ['value' => 'yes', 'note' => []])
            ->call('save')
            ->assertHasErrors(['form.features']);
    }

    public function test_feature_matrix_shows_groups_with_translated_names(): void
    {
        $feature = Feature::factory()->create(['name' => ['uz' => 'Oflayn rejim', 'en' => 'Offline mode']]);

        Livewire::test(ProductEdit::class)
            ->assertSee('Oflayn rejim')
            ->assertSee('data-feature-group="'.$feature->feature_group_id.'"', false)
            ->assertSee(__('admin.products.value_unknown'));
    }

    // ---- Media ----

    public function test_images_are_uploaded_ordered_and_given_alt_texts(): void
    {
        Storage::fake('public');

        $this->validForm()
            ->set('form.newImages', [UploadedFile::fake()->image('first.png'), UploadedFile::fake()->image('second.webp')])
            ->assertHasNoErrors()
            ->assertCount('form.images', 2)
            ->assertSet('form.newImages', [])
            ->call('moveImage', 1, -1)
            ->set('form.images.0.alt.uz', 'Asosiy')
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::query()->sole();
        $images = $product->images;

        $this->assertCount(2, $images);
        $this->assertSame([0, 1], $images->pluck('sort_order')->all());
        $this->assertStringEndsWith('.webp', $images[0]->path);
        $this->assertStringStartsWith('products/'.$product->id.'/images/', $images[0]->path);
        $this->assertSame(['uz' => 'Asosiy'], $images[0]->getTranslations('alt'));
        Storage::disk('public')->assertExists($images->pluck('path')->all());
    }

    public function test_removing_an_image_deletes_its_file_after_save(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        $keptPath = UploadedFile::fake()->image('kept.png')->store('products/'.$product->id.'/images', 'public');
        $removedPath = UploadedFile::fake()->image('removed.png')->store('products/'.$product->id.'/images', 'public');
        $kept = ProductImage::factory()->for($product)->create(['path' => $keptPath, 'sort_order' => 1]);
        ProductImage::factory()->for($product)->create(['path' => $removedPath, 'sort_order' => 0]);

        $component = Livewire::test(ProductEdit::class, ['product' => $product])
            ->assertSee('data-saved-image', false)
            ->call('removeImage', 0);

        Storage::disk('public')->assertExists($removedPath);

        $component->set('form.newImages', [UploadedFile::fake()->image('replacement.jpg')])
            ->call('save')
            ->assertHasNoErrors();

        $images = $product->refresh()->images;
        $this->assertSame($kept->id, $images[0]->id);
        $this->assertSame(0, $images[0]->sort_order);
        $this->assertCount(2, $images);
        Storage::disk('public')->assertMissing($removedPath);
        Storage::disk('public')->assertExists([$keptPath, $images[1]->path]);
    }

    public function test_svg_and_oversized_images_are_rejected(): void
    {
        Storage::fake('public');

        $this->validForm()
            ->set('form.newImages', [UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')])
            ->assertHasErrors(['form.newImages.0'])
            ->assertCount('form.images', 0)
            ->set('form.newImages', [UploadedFile::fake()->image('huge.png')->size(5000)])
            ->assertHasErrors(['form.newImages.0' => 'max'])
            ->assertCount('form.images', 0);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_an_injected_image_row_without_a_file_is_rejected(): void
    {
        $this->validForm()
            ->set('form.images', [['key' => 'x', 'id' => null, 'upload' => 'not-a-file', 'alt' => []]])
            ->call('save')
            ->assertHasErrors(['form.images.0.upload']);

        $this->assertSame(0, Product::query()->count());
    }

    public function test_brochure_must_be_a_pdf_and_is_replaced_and_removed(): void
    {
        Storage::fake('public');

        $this->validForm()
            ->set('form.brochureUpload', UploadedFile::fake()->image('brochure.png'))
            ->call('save')
            ->assertHasErrors(['form.brochureUpload'])
            ->assertDispatched('product-form-invalid', tab: 'media');

        $this->validForm()
            ->set('form.brochureUpload', UploadedFile::fake()->create('brochure.pdf', 200, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::query()->sole();
        $first = $product->brochure;
        $this->assertStringStartsWith('products/'.$product->id.'/brochure/', $first);
        Storage::disk('public')->assertExists($first);

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->assertSee('data-current-brochure', false)
            ->set('form.brochureUpload', UploadedFile::fake()->create('new.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();

        $second = $product->refresh()->brochure;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->call('removeBrochure')
            ->assertSee(__('admin.products.brochure_will_be_removed'))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($product->refresh()->brochure);
        Storage::disk('public')->assertMissing($second);
    }

    // ---- Transaction ----

    public function test_the_whole_save_rolls_back_and_removes_new_files_when_one_part_fails(): void
    {
        Storage::fake('public');
        $vendor = Vendor::factory()->create();
        $category = Category::factory()->create();

        try {
            app(SaveProduct::class)->handle(null, [
                'product' => [
                    'vendor_id' => $vendor->id,
                    'category_id' => $category->id,
                    'name' => 'Broken',
                    'slug' => 'broken-'.Str::lower(Str::random(6)),
                    'status' => 'draft',
                ],
                'industries' => [],
                'integrations' => [],
                'hardware_types' => [],
                // A feature that does not exist: the foreign key fails after the files are written.
                'features' => [999999 => ['value' => 'yes', 'note' => []]],
                'editions' => [[
                    'id' => null, 'name' => 'Start', 'slug' => 'start', 'description' => [], 'includes' => [],
                    'license_type' => 'subscription', 'price_display' => 'on_request', 'price' => null,
                    'currency' => 'UZS', 'price_period' => null, 'limits' => null, 'is_recommended' => false, 'sort_order' => 0,
                ]],
                'images' => [['id' => null, 'upload' => UploadedFile::fake()->image('a.png'), 'alt' => []]],
                'brochure' => UploadedFile::fake()->create('b.pdf', 10, 'application/pdf'),
                'remove_brochure' => false,
            ]);

            $this->fail('The save should have failed.');
        } catch (QueryException) {
            // expected
        }

        $this->assertSame(0, Product::withTrashed()->count());
        $this->assertSame(0, Edition::query()->count());
        $this->assertSame(0, ProductImage::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    private function validForm(): Testable
    {
        return Livewire::test(ProductEdit::class)
            ->set('form.name', 'Valid '.Str::random(6))
            ->set('form.vendor_id', (string) Vendor::factory()->create()->id)
            ->set('form.category_id', (string) Category::factory()->create()->id);
    }
}
