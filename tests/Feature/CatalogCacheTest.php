<?php

namespace Tests\Feature;

use App\Actions\Admin\Catalog\DeleteCatalogRecord;
use App\Actions\Admin\Catalog\SaveCategory;
use App\Actions\Admin\Catalog\SaveFeature;
use App\Actions\Admin\Catalog\SaveFeatureGroup;
use App\Actions\Admin\Catalog\SaveHardwareType;
use App\Actions\Admin\Catalog\SaveIndustry;
use App\Actions\Admin\Catalog\SaveIntegration;
use App\Livewire\Admin\Leads\LeadEdit;
use App\Livewire\Admin\Products\ProductEdit;
use App\Livewire\Admin\Products\ProductIndex;
use App\Livewire\Admin\Vendors\VendorEdit;
use App\Livewire\Admin\Vendors\VendorIndex;
use App\Models\Category;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Integration;
use App\Models\Lead;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\CatalogCache;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogCacheTest extends TestCase
{
    use RefreshDatabase;

    private CatalogCache $catalogCache;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
        $this->catalogCache = app(CatalogCache::class);
    }

    // ---- Service ----

    public function test_remember_caches_until_invalidated(): void
    {
        $calls = 0;
        $compute = function () use (&$calls): int {
            return ++$calls;
        };

        $this->assertSame(1, $this->catalogCache->remember('solutions:uz', 60, $compute));
        $this->assertSame(1, $this->catalogCache->remember('solutions:uz', 60, $compute));

        $this->catalogCache->invalidate();

        $this->assertSame(2, $this->catalogCache->remember('solutions:uz', 60, $compute));
    }

    public function test_keys_carry_the_version_and_change_on_invalidate(): void
    {
        $key = $this->catalogCache->key('solutions:uz');

        $this->assertSame($key, $this->catalogCache->key('solutions:uz'));
        $this->assertStringStartsWith('catalog:'.$this->catalogCache->version().':', $key);

        $this->catalogCache->invalidate();

        $this->assertNotSame($key, $this->catalogCache->key('solutions:uz'));
    }

    public function test_a_lost_version_entry_starts_a_new_version(): void
    {
        $old = $this->catalogCache->version();
        Cache::forget(CatalogCache::VERSION_KEY);

        $this->assertNotSame($old, $this->catalogCache->version());
    }

    public function test_it_works_on_the_file_store(): void
    {
        $path = storage_path('framework/testing/catalog-cache-'.Str::random(8));
        config(['cache.stores.catalog-test' => ['driver' => 'file', 'path' => $path]]);
        $catalogCache = new CatalogCache(Cache::store('catalog-test'));

        try {
            $this->assertSame('a', $catalogCache->remember('x', 60, fn () => 'a'));
            $this->assertSame('a', $catalogCache->remember('x', 60, fn () => 'b'));
            $catalogCache->invalidate();
            $this->assertSame('b', $catalogCache->remember('x', 60, fn () => 'b'));
        } finally {
            File::deleteDirectory($path);
        }
    }

    // ---- Admin saves invalidate the cache ----

    /**
     * @return array<string, array{Closure(): void}>
     */
    public static function catalogChanges(): array
    {
        return [
            'save category' => [fn () => app(SaveCategory::class)->handle(Category::factory()->create(), ['sort_order' => 3])],
            'save industry' => [fn () => app(SaveIndustry::class)->handle(Industry::factory()->create(), ['sort_order' => 3])],
            'save integration' => [fn () => app(SaveIntegration::class)->handle(Integration::factory()->create(), ['name' => 'Renamed'])],
            'save hardware type' => [fn () => app(SaveHardwareType::class)->handle(HardwareType::factory()->create(), ['sort_order' => 3])],
            'save feature group' => [fn () => app(SaveFeatureGroup::class)->handle(FeatureGroup::factory()->create(), ['sort_order' => 3])],
            'save feature' => [function (): void {
                $feature = Feature::factory()->create();
                app(SaveFeature::class)->handle($feature->group, $feature, ['sort_order' => 3]);
            }],
            'delete industry' => [fn () => app(DeleteCatalogRecord::class)->handle(Industry::factory()->create())],
            'delete product' => [fn () => app(DeleteCatalogRecord::class)->handle(Product::factory()->create())],
        ];
    }

    /**
     * @param  Closure(): void  $change
     */
    #[DataProvider('catalogChanges')]
    public function test_catalog_actions_invalidate_the_cache(Closure $change): void
    {
        $version = $this->catalogCache->version();

        $change();

        $this->assertNotSame($version, $this->catalogCache->version());
    }

    public function test_vendor_save_and_delete_from_the_admin_invalidate_the_cache(): void
    {
        $version = $this->catalogCache->version();

        Livewire::test(VendorEdit::class)
            ->set('form.name', 'Cache Vendor')
            ->set('form.slug', 'cache-vendor')
            ->set('form.country', 'UZ')
            ->set('form.market', 'local')
            ->set('form.partner_level', 'reseller')
            ->call('save')
            ->assertHasNoErrors();

        $afterSave = $this->catalogCache->version();
        $this->assertNotSame($version, $afterSave);

        $vendor = Vendor::query()->where('slug', 'cache-vendor')->firstOrFail();

        Livewire::test(VendorIndex::class)
            ->call('confirmDelete', $vendor->id)
            ->call('deleteConfirmed');

        $this->assertModelMissing($vendor);
        $this->assertNotSame($afterSave, $this->catalogCache->version());
    }

    public function test_product_save_and_restore_from_the_admin_invalidate_the_cache(): void
    {
        $version = $this->catalogCache->version();

        Livewire::test(ProductEdit::class)
            ->set('form.name', 'Cache Product '.Str::random(4))
            ->set('form.vendor_id', (string) Vendor::factory()->create()->id)
            ->set('form.category_id', (string) Category::factory()->create()->id)
            ->call('save')
            ->assertHasNoErrors();

        $afterSave = $this->catalogCache->version();
        $this->assertNotSame($version, $afterSave);

        $product = Product::factory()->create();
        $product->delete();
        $afterDelete = $this->catalogCache->version();

        Livewire::test(ProductIndex::class)
            ->set('trashed', 'only')
            ->call('restore', $product->id)
            ->assertHasNoErrors();

        $this->assertNotSoftDeleted($product);
        $this->assertNotSame($afterDelete, $this->catalogCache->version());
    }

    public function test_failed_validation_does_not_invalidate_the_cache(): void
    {
        $version = $this->catalogCache->version();

        Livewire::test(VendorEdit::class)
            ->set('form.name', '')
            ->call('save')
            ->assertHasErrors('form.name');

        $this->assertSame($version, $this->catalogCache->version());
    }

    public function test_lead_updates_do_not_touch_the_catalog_cache(): void
    {
        $version = $this->catalogCache->version();
        $lead = Lead::factory()->create();

        Livewire::test(LeadEdit::class, ['lead' => $lead])
            ->set('form.status', 'won')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($version, $this->catalogCache->version());
    }
}
