<?php

namespace Tests\Feature;

use App\Enums\SalesModel;
use App\Livewire\Admin\Products\ProductEdit;
use App\Livewire\Admin\Products\ProductIndex;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminProductSalesModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_rows_without_a_sales_model_default_to_licence_resale(): void
    {
        $id = DB::table('products')->insertGetId([
            'vendor_id' => Vendor::factory()->create()->id,
            'category_id' => Category::factory()->create()->id,
            'name' => 'Legacy Row',
            'slug' => 'legacy-row',
        ]);

        $product = Product::query()->findOrFail($id);
        $this->assertSame(SalesModel::LicenseResale, $product->sales_model);
        $this->assertNull($product->referral_url);
        $this->assertNull($product->revenue_share_percent);
        $this->assertNull($product->commercial_notes);
    }

    public function test_new_products_default_to_licence_resale(): void
    {
        $this->assertSame(SalesModel::LicenseResale, (new Product)->sales_model);

        $this->validForm()
            ->assertSet('form.sales_model', 'license_resale')
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::query()->sole();
        $this->assertSame(SalesModel::LicenseResale, $product->sales_model);
        $this->assertNull($product->referral_url);
        $this->assertNull($product->revenue_share_percent);
    }

    /**
     * @return array<string, array{string, array<string, string>, array<string, ?string>}>
     */
    public static function salesModelProvider(): array
    {
        return [
            'referral' => ['referral', ['referral_url' => 'https://vendor.example.com/signup?ref=rsg'], [
                'referral_url' => 'https://vendor.example.com/signup?ref=rsg', 'revenue_share_percent' => null,
            ]],
            'licence resale' => ['license_resale', [], ['referral_url' => null, 'revenue_share_percent' => null]],
            'revenue share' => ['revenue_share', ['revenue_share_percent' => '12.5'], [
                'referral_url' => null, 'revenue_share_percent' => '12.50',
            ]],
        ];
    }

    /**
     * @param  array<string, string>  $fields
     * @param  array<string, ?string>  $expected
     */
    #[DataProvider('salesModelProvider')]
    public function test_each_sales_model_saves(string $model, array $fields, array $expected): void
    {
        $form = $this->validForm()->set('form.sales_model', $model);

        foreach ($fields as $field => $value) {
            $form->set('form.'.$field, $value);
        }

        $form->set('form.commercial_notes', '  Contract until [PLACEHOLDER: date]  ')
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::query()->sole();
        $this->assertSame(SalesModel::from($model), $product->sales_model);
        $this->assertSame($expected['referral_url'], $product->referral_url);
        $this->assertSame($expected['revenue_share_percent'], $product->revenue_share_percent);
        $this->assertSame('Contract until [PLACEHOLDER: date]', $product->commercial_notes);
    }

    public function test_referral_needs_an_http_or_https_url(): void
    {
        $this->validForm()
            ->set('form.sales_model', 'referral')
            ->call('save')
            ->assertHasErrors(['form.referral_url' => 'required'])
            ->assertDispatched('product-form-invalid', tab: 'sales')
            ->assertSee(__('admin.products.errors.referral_url_required'))
            ->assertSee('data-tab-error', false);

        foreach (['javascript:alert(1)', 'ftp://vendor.example.com/file', 'not a url', 'https://example.com/'.str_repeat('a', 2048)] as $url) {
            $this->validForm()
                ->set('form.sales_model', 'referral')
                ->set('form.referral_url', $url)
                ->call('save')
                ->assertHasErrors(['form.referral_url']);
        }

        $this->assertSame(0, Product::query()->count());
    }

    public function test_switching_the_model_clears_the_link_and_the_share_but_keeps_the_notes(): void
    {
        $product = Product::factory()->referral('https://vendor.example.com/ref/rsg')->create(['commercial_notes' => 'Keep me']);

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->assertSet('form.sales_model', 'referral')
            ->assertSet('form.referral_url', 'https://vendor.example.com/ref/rsg')
            ->assertSet('form.commercial_notes', 'Keep me')
            ->set('form.sales_model', 'revenue_share')
            ->set('form.revenue_share_percent', '30')
            ->call('save')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertSame(SalesModel::RevenueShare, $product->sales_model);
        $this->assertNull($product->referral_url);
        $this->assertSame('30.00', $product->revenue_share_percent);
        $this->assertSame('Keep me', $product->commercial_notes);

        // A hidden field still holding a value (or a tampered request) is cleared on save.
        Livewire::test(ProductEdit::class, ['product' => $product])
            ->assertSet('form.revenue_share_percent', '30')
            ->set('form.sales_model', 'license_resale')
            ->set('form.referral_url', 'javascript:alert(1)')
            ->call('save')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertSame(SalesModel::LicenseResale, $product->sales_model);
        $this->assertNull($product->referral_url);
        $this->assertNull($product->revenue_share_percent);
        $this->assertSame('Keep me', $product->commercial_notes);
    }

    public function test_revenue_share_must_be_between_0_and_100_with_two_decimals(): void
    {
        foreach (['-1', '100.01', '12.345', 'abc'] as $percent) {
            $this->validForm()
                ->set('form.sales_model', 'revenue_share')
                ->set('form.revenue_share_percent', $percent)
                ->call('save')
                ->assertHasErrors(['form.revenue_share_percent'])
                ->assertDispatched('product-form-invalid', tab: 'sales');
        }

        $this->assertSame(0, Product::query()->count());

        foreach (['0', '100', '', '99.99'] as $percent) {
            $this->validForm()
                ->set('form.sales_model', 'revenue_share')
                ->set('form.revenue_share_percent', $percent)
                ->call('save')
                ->assertHasNoErrors();
        }

        $this->assertSame(['0.00', '100.00', null, '99.99'], Product::query()->orderBy('id')->pluck('revenue_share_percent')->all());
    }

    public function test_invalid_sales_model_and_long_notes_are_rejected(): void
    {
        $this->validForm()
            ->set('form.sales_model', 'affiliate')
            ->set('form.commercial_notes', str_repeat('a', 2001))
            ->call('save')
            ->assertHasErrors(['form.sales_model', 'form.commercial_notes' => 'max'])
            ->assertDispatched('product-form-invalid', tab: 'sales');

        $this->validForm()
            ->set('form.sales_model', '')
            ->call('save')
            ->assertHasErrors(['form.sales_model' => 'required']);

        $this->assertSame(0, Product::query()->count());
    }

    public function test_sales_tab_shows_fields_for_the_chosen_model_with_internal_notes(): void
    {
        $this->get(route('admin.products.create'))
            ->assertOk()
            ->assertSeeInOrder(['data-product-tab="pricing"', 'data-product-tab="sales"', 'data-product-tab="features"'], false);

        $this->validForm()
            ->assertSee(SalesModel::Referral->label())
            ->assertSee(__('admin.products.commercial_notes'))
            ->assertDontSee('data-referral-url', false)
            ->assertDontSee('data-revenue-share', false)
            ->set('form.sales_model', 'referral')
            ->assertSee('data-referral-url', false)
            ->assertDontSee('data-revenue-share', false)
            ->set('form.sales_model', 'revenue_share')
            ->assertDontSee('data-referral-url', false)
            ->assertSee('data-revenue-share', false)
            ->assertSee(__('admin.products.internal_note'));
    }

    public function test_internal_terms_are_hidden_from_serialization(): void
    {
        $product = Product::factory()->revenueShare('15.00')->create(['commercial_notes' => 'Secret terms']);
        $product->refresh();

        $this->assertSame('15.00', $product->revenue_share_percent);
        $this->assertArrayNotHasKey('revenue_share_percent', $product->toArray());
        $this->assertArrayNotHasKey('commercial_notes', $product->toArray());
        $this->assertStringNotContainsString('Secret terms', $product->toJson());
        $this->assertStringNotContainsString('revenue_share_percent', $product->toJson());
        $this->assertStringNotContainsString('Secret terms', Product::query()->get()->toJson());
        $this->assertArrayNotHasKey('sales_model', $product->toArray());
        $this->assertSame(SalesModel::RevenueShare, $product->sales_model);
    }

    public function test_referral_url_is_hidden_from_serialization_but_stays_readable_for_the_admin(): void
    {
        $product = Product::factory()->referral('https://example.com/ref/secret')->create();
        $product->refresh();

        $this->assertArrayNotHasKey('referral_url', $product->toArray());
        $this->assertStringNotContainsString('ref/secret', $product->toJson());
        $this->assertSame('https://example.com/ref/secret', $product->referral_url);

        Livewire::test(ProductEdit::class, ['product' => $product])
            ->assertSet('form.sales_model', 'referral')
            ->assertSet('form.referral_url', 'https://example.com/ref/secret');
    }

    public function test_list_shows_the_sales_model_and_filters_by_it(): void
    {
        Product::factory()->referral()->create(['name' => 'Referral Product']);
        Product::factory()->revenueShare()->create(['name' => 'Share Product']);
        Product::factory()->create(['name' => 'Resale Product']);

        Livewire::test(ProductIndex::class)
            ->assertSee('data-sales-model="referral"', false)
            ->assertSee(SalesModel::RevenueShare->label())
            ->set('salesModel', 'referral')
            ->assertSee('Referral Product')
            ->assertDontSee('Share Product')
            ->assertDontSee('Resale Product')
            ->set('salesModel', 'license_resale')
            ->assertSee('Resale Product')
            ->assertDontSee('Referral Product')
            ->set('salesModel', 'mars')
            ->assertSee('Referral Product')
            ->assertSee('Share Product')
            ->assertSee('Resale Product');

        $this->get(route('admin.products.index', ['sales_model' => 'revenue_share']))
            ->assertOk()
            ->assertSee('Share Product')
            ->assertDontSee('Referral Product');
    }

    private function validForm(): Testable
    {
        return Livewire::test(ProductEdit::class)
            ->set('form.name', 'Valid '.Str::random(6))
            ->set('form.vendor_id', (string) Vendor::factory()->create()->id)
            ->set('form.category_id', (string) Category::factory()->create()->id);
    }
}
