<?php

namespace Tests\Feature;

use App\Enums\Market;
use App\Enums\PartnerLevel;
use App\Livewire\Admin\Vendors\VendorEdit;
use App\Livewire\Admin\Vendors\VendorIndex;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminVendorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_list_renders_vendors_with_enum_labels_and_missing_languages(): void
    {
        Vendor::factory()->create([
            'name' => 'Alpha Soft',
            'market' => Market::Local,
            'partner_level' => PartnerLevel::Reseller,
            'description' => ['uz' => 'Tavsif'],
        ]);

        $this->get(route('admin.vendors.index'))
            ->assertOk()
            ->assertSee('Alpha Soft')
            ->assertSee(Market::Local->label())
            ->assertSee(PartnerLevel::Reseller->label())
            ->assertSee('data-missing-locales="ru,en"', false);
    }

    public function test_search_matches_name_and_slug(): void
    {
        Vendor::factory()->create(['name' => 'Alpha Soft', 'slug' => 'alpha-soft']);
        Vendor::factory()->create(['name' => 'Beta Systems', 'slug' => 'beta-systems']);

        Livewire::test(VendorIndex::class)
            ->set('search', 'alpha')
            ->assertSee('Alpha Soft')
            ->assertDontSee('Beta Systems')
            ->set('search', 'beta-sys')
            ->assertSee('Beta Systems')
            ->assertDontSee('Alpha Soft');
    }

    public function test_search_treats_like_wildcards_literally(): void
    {
        Vendor::factory()->create(['name' => 'Alpha Soft']);

        Livewire::test(VendorIndex::class)
            ->set('search', '%')
            ->assertDontSee('Alpha Soft')
            ->assertSee(__('admin.common.empty'));
    }

    public function test_filters_by_status_market_and_partner_level(): void
    {
        Vendor::factory()->local()->create(['name' => 'Local Active', 'partner_level' => PartnerLevel::Reseller]);
        Vendor::factory()->global()->inactive()->create(['name' => 'Global Hidden', 'partner_level' => PartnerLevel::Referral]);

        Livewire::test(VendorIndex::class)
            ->set('active', '0')
            ->assertSee('Global Hidden')
            ->assertDontSee('Local Active')
            ->set('active', '')
            ->set('market', 'local')
            ->assertSee('Local Active')
            ->assertDontSee('Global Hidden')
            ->set('market', '')
            ->set('partnerLevel', 'referral')
            ->assertSee('Global Hidden')
            ->assertDontSee('Local Active');
    }

    public function test_default_sort_is_sort_order_then_name_and_per_page_is_whitelisted(): void
    {
        Vendor::factory()->create(['name' => 'Zeta', 'sort_order' => 1]);
        Vendor::factory()->create(['name' => 'Beta', 'sort_order' => 2]);
        Vendor::factory()->create(['name' => 'Alpha', 'sort_order' => 2]);

        Livewire::test(VendorIndex::class)
            ->assertSeeInOrder(['Zeta', 'Alpha', 'Beta'])
            ->set('sort', 'name')
            ->assertSeeInOrder(['Alpha', 'Beta', 'Zeta'])
            ->set('perPage', 7)
            ->assertViewHas('vendors', fn ($vendors) => $vendors->perPage() === 25)
            ->set('perPage', 10)
            ->assertViewHas('vendors', fn ($vendors) => $vendors->perPage() === 10);
    }

    public function test_admin_can_create_a_vendor_with_a_suggested_slug(): void
    {
        Livewire::test(VendorEdit::class)
            ->set('form.name', 'Moy Sklad Test')
            ->assertSet('form.slug', 'moy-sklad-test')
            ->set('form.country', 'uz')
            ->set('form.market', 'local')
            ->set('form.partner_level', 'reseller')
            ->set('form.website_url', 'https://example.com')
            ->set('form.description.uz', 'Tavsif')
            ->set('form.description.ru', '  ')
            ->set('form.sort_order', '5')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.vendors.index'));

        $vendor = Vendor::query()->sole();

        $this->assertSame('moy-sklad-test', $vendor->slug);
        $this->assertSame('UZ', $vendor->country);
        $this->assertSame(Market::Local, $vendor->market);
        $this->assertSame(PartnerLevel::Reseller, $vendor->partner_level);
        $this->assertSame(['uz' => 'Tavsif'], $vendor->getTranslations('description'));
        $this->assertSame(5, $vendor->sort_order);
        $this->assertTrue($vendor->is_active);
        $this->assertSame(__('admin.common.saved'), session('admin.status'));
    }

    public function test_typed_slug_is_not_overwritten_by_the_name(): void
    {
        Livewire::test(VendorEdit::class)
            ->set('form.slug', 'my-own-slug')
            ->set('form.name', 'Another Name')
            ->assertSet('form.slug', 'my-own-slug');
    }

    public function test_required_fields_are_validated(): void
    {
        Livewire::test(VendorEdit::class)
            ->set('form.name', '')
            ->call('save')
            ->assertHasErrors([
                'form.name' => 'required',
                'form.slug' => 'required',
                'form.country' => 'required',
                'form.market' => 'required',
                'form.partner_level' => 'required',
            ])
            ->assertSee(__('admin.common.errors_summary'));

        $this->assertSame(0, Vendor::query()->count());
    }

    public function test_slug_must_be_unique_and_well_formed_and_enums_valid(): void
    {
        Vendor::factory()->create(['slug' => 'taken']);

        $component = Livewire::test(VendorEdit::class)
            ->set('form.name', 'New')
            ->set('form.slug', 'taken')
            ->set('form.country', 'UZ')
            ->set('form.market', 'nowhere')
            ->set('form.partner_level', 'boss')
            ->set('form.website_url', 'javascript:alert(1)')
            ->call('save')
            ->assertHasErrors(['form.slug' => 'unique', 'form.market', 'form.partner_level', 'form.website_url']);

        $component->set('form.slug', 'Bad Slug!')
            ->call('save')
            ->assertHasErrors(['form.slug' => 'regex'])
            ->assertSee(__('admin.common.slug_format'));
    }

    public function test_country_must_be_two_letters(): void
    {
        Livewire::test(VendorEdit::class)
            ->set('form.country', 'UZB')
            ->call('save')
            ->assertHasErrors(['form.country']);
    }

    public function test_edit_updates_fields_and_keeps_the_slug(): void
    {
        $vendor = Vendor::factory()->create(['name' => 'Old Name', 'slug' => 'old-name']);

        Livewire::test(VendorEdit::class, ['vendor' => $vendor])
            ->assertSet('form.name', 'Old Name')
            ->assertSet('form.suggestSlug', false)
            ->set('form.name', 'Brand New Name')
            ->assertSet('form.slug', 'old-name')
            ->set('form.is_active', false)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.vendors.index'));

        $vendor->refresh();
        $this->assertSame('Brand New Name', $vendor->name);
        $this->assertSame('old-name', $vendor->slug);
        $this->assertFalse($vendor->is_active);
    }

    public function test_edit_can_keep_its_own_slug_and_clear_a_translation(): void
    {
        $vendor = Vendor::factory()->create(['slug' => 'same', 'description' => ['uz' => 'A', 'ru' => 'B', 'en' => 'C']]);

        Livewire::test(VendorEdit::class, ['vendor' => $vendor])
            ->set('form.description.ru', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['uz' => 'A', 'en' => 'C'], $vendor->refresh()->getTranslations('description'));
    }

    public function test_delete_needs_confirmation(): void
    {
        $vendor = Vendor::factory()->create(['name' => 'Gone Soon']);

        Livewire::test(VendorIndex::class)
            ->call('confirmDelete', $vendor->id)
            ->assertSet('confirmingDeleteId', $vendor->id)
            ->assertSee('data-delete-dialog', false)
            ->call('cancelDelete')
            ->assertSet('confirmingDeleteId', null);

        $this->assertModelExists($vendor);

        Livewire::test(VendorIndex::class)
            ->call('confirmDelete', $vendor->id)
            ->call('deleteConfirmed')
            ->assertSee(__('admin.common.deleted'));

        $this->assertModelMissing($vendor);
    }

    public function test_delete_is_blocked_when_the_vendor_has_products_even_soft_deleted(): void
    {
        $vendor = Vendor::factory()->create();
        Product::factory()->for($vendor)->create()->delete();

        Livewire::test(VendorIndex::class)
            ->call('confirmDelete', $vendor->id)
            ->call('deleteConfirmed')
            ->assertSet('flashType', 'error')
            ->assertSee(__('admin.vendors.delete_blocked', ['count' => 1]));

        $this->assertModelExists($vendor);
    }

    public function test_confirm_delete_of_unknown_id_is_404(): void
    {
        Livewire::test(VendorIndex::class)
            ->call('confirmDelete', 999999)
            ->assertNotFound();
    }

    public function test_logo_is_uploaded_to_the_public_disk(): void
    {
        Storage::fake('public');

        Livewire::test(VendorEdit::class)
            ->set('form.name', 'Logo Vendor')
            ->set('form.country', 'UZ')
            ->set('form.market', 'local')
            ->set('form.partner_level', 'reseller')
            ->set('form.logoUpload', UploadedFile::fake()->image('logo.png', 200, 200))
            ->call('save')
            ->assertHasNoErrors();

        $vendor = Vendor::query()->sole();

        $this->assertNotNull($vendor->logo);
        $this->assertStringStartsWith('vendors/', $vendor->logo);
        Storage::disk('public')->assertExists($vendor->logo);
    }

    public function test_replacing_the_logo_deletes_the_old_file(): void
    {
        Storage::fake('public');
        $old = UploadedFile::fake()->image('old.png')->store('vendors', 'public');
        $vendor = Vendor::factory()->create(['logo' => $old]);

        Livewire::test(VendorEdit::class, ['vendor' => $vendor])
            ->assertSee('data-current-logo', false)
            ->set('form.logoUpload', UploadedFile::fake()->image('new.jpg'))
            ->call('save')
            ->assertHasNoErrors();

        $vendor->refresh();

        $this->assertNotSame($old, $vendor->logo);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($vendor->logo);
    }

    public function test_logo_can_be_removed(): void
    {
        Storage::fake('public');
        $old = UploadedFile::fake()->image('old.png')->store('vendors', 'public');
        $vendor = Vendor::factory()->create(['logo' => $old]);

        Livewire::test(VendorEdit::class, ['vendor' => $vendor])
            ->call('removeLogo')
            ->assertSee(__('admin.vendors.logo_will_be_removed'))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($vendor->refresh()->logo);
        Storage::disk('public')->assertMissing($old);
    }

    public function test_logo_must_be_a_small_image(): void
    {
        Storage::fake('public');

        Livewire::test(VendorEdit::class)
            ->set('form.logoUpload', UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'))
            ->call('save')
            ->assertHasErrors(['form.logoUpload']);

        Livewire::test(VendorEdit::class)
            ->set('form.logoUpload', UploadedFile::fake()->image('huge.png')->size(3000))
            ->call('save')
            ->assertHasErrors(['form.logoUpload' => 'max']);
    }

    public function test_svg_logo_is_rejected(): void
    {
        Storage::fake('public');

        Livewire::test(VendorEdit::class)
            ->set('form.logoUpload', UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'))
            ->call('save')
            ->assertHasErrors(['form.logoUpload']);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_deleting_a_vendor_deletes_its_logo(): void
    {
        Storage::fake('public');
        $logo = UploadedFile::fake()->image('logo.png')->store('vendors', 'public');
        $vendor = Vendor::factory()->create(['logo' => $logo]);

        Livewire::test(VendorIndex::class)
            ->call('confirmDelete', $vendor->id)
            ->call('deleteConfirmed');

        $this->assertModelMissing($vendor);
        Storage::disk('public')->assertMissing($logo);
    }
}
