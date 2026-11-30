<?php

namespace Tests\Feature;

use App\Livewire\Admin\Categories\CategoryEdit;
use App\Livewire\Admin\Categories\CategoryIndex;
use App\Livewire\Admin\FeatureGroups\FeatureGroupEdit;
use App\Livewire\Admin\FeatureGroups\FeatureGroupIndex;
use App\Livewire\Admin\HardwareTypes\HardwareTypeEdit;
use App\Livewire\Admin\HardwareTypes\HardwareTypeIndex;
use App\Livewire\Admin\Industries\IndustryEdit;
use App\Livewire\Admin\Industries\IndustryIndex;
use App\Livewire\Admin\Integrations\IntegrationEdit;
use App\Livewire\Admin\Integrations\IntegrationIndex;
use App\Livewire\Admin\Products\ProductEdit;
use App\Livewire\Admin\Products\ProductIndex;
use App\Livewire\Admin\Vendors\VendorEdit;
use App\Livewire\Admin\Vendors\VendorIndex;
use App\Models\Category;
use App\Models\FeatureGroup;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Integration;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Access control for every catalog reference screen (list, create, edit).
 */
class AdminCatalogAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, class-string, class-string, class-string, class-string}>
     */
    public static function entities(): array
    {
        return [
            'vendors' => ['vendors', 'vendor', Vendor::class, VendorIndex::class, VendorEdit::class],
            'categories' => ['categories', 'category', Category::class, CategoryIndex::class, CategoryEdit::class],
            'products' => ['products', 'product', Product::class, ProductIndex::class, ProductEdit::class],
            'industries' => ['industries', 'industry', Industry::class, IndustryIndex::class, IndustryEdit::class],
            'integrations' => ['integrations', 'integration', Integration::class, IntegrationIndex::class, IntegrationEdit::class],
            'hardware types' => ['hardware-types', 'hardwareType', HardwareType::class, HardwareTypeIndex::class, HardwareTypeEdit::class],
            'feature groups' => ['feature-groups', 'featureGroup', FeatureGroup::class, FeatureGroupIndex::class, FeatureGroupEdit::class],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('entities')]
    public function test_guest_is_redirected_to_login(string $route, string $parameter, string $model): void
    {
        $record = $model::factory()->create();

        $this->get(route("admin.$route.index"))->assertRedirect(route('admin.login'));
        $this->get(route("admin.$route.create"))->assertRedirect(route('admin.login'));
        $this->get(route("admin.$route.edit", [$parameter => $record]))->assertRedirect(route('admin.login'));
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('entities')]
    public function test_non_admin_gets_403(string $route, string $parameter, string $model): void
    {
        $record = $model::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get(route("admin.$route.index"))->assertForbidden();
        $this->get(route("admin.$route.create"))->assertForbidden();
        $this->get(route("admin.$route.edit", [$parameter => $record]))->assertForbidden();
    }

    /**
     * @param  class-string<Model>  $model
     * @param  class-string  $index
     * @param  class-string  $edit
     */
    #[DataProvider('entities')]
    public function test_components_recheck_admin_access(string $route, string $parameter, string $model, string $index, string $edit): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test($index)->assertForbidden();
        Livewire::test($edit)->assertForbidden();
    }

    /**
     * @param  class-string<Model>  $model
     * @param  class-string  $index
     * @param  class-string  $edit
     */
    #[DataProvider('entities')]
    public function test_admin_can_open_list_create_and_edit(string $route, string $parameter, string $model, string $index, string $edit): void
    {
        $record = $model::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route("admin.$route.index"))->assertOk()->assertSeeLivewire($index)
            ->assertSee('aria-current="page"', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->get(route("admin.$route.create"))->assertOk()->assertSeeLivewire($edit);
        $this->get(route("admin.$route.edit", [$parameter => $record]))->assertOk()->assertSeeLivewire($edit);
    }

    public function test_bad_list_query_values_fall_back_to_defaults(): void
    {
        Vendor::factory()->create(['name' => 'Still Listed']);
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/vendors?per_page=abc&sort=nope&market=mars&active=maybe')
            ->assertOk()
            ->assertSee('Still Listed');
    }

    public function test_admin_lang_files_have_the_same_keys(): void
    {
        $keys = fn (string $locale): array => array_keys(Arr::dot(require lang_path("$locale/admin.php")));

        $this->assertSame($keys('en'), $keys('ru'));
        $this->assertSame($keys('en'), $keys('uz'));
    }

    public function test_unknown_record_returns_404(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/vendors/999999/edit')->assertNotFound();
    }

    public function test_nav_links_catalog_and_lead_screens(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $html = $this->get(route('admin.vendors.index'))->assertOk()->getContent();

        foreach (['vendors', 'categories', 'products', 'industries', 'integrations', 'feature-groups', 'hardware-types', 'leads'] as $route) {
            $this->assertStringContainsString('href="'.route("admin.$route.index").'"', $html);
        }

        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('admin.vendors.index'), '#').'"\s+aria-current="page"#', $html);
        $this->assertSame(0, substr_count($html, __('admin.nav.soon')));
    }
}
