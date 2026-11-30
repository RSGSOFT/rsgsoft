<?php

namespace Tests\Feature;

use App\Livewire\Admin\Products\ProductEdit;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\ProductCard;
use App\Support\SafeUrl;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * /{locale}/go/{slug} and the referral click total (catalog spec §5.11).
 */
class ProductReferralRedirectTest extends TestCase
{
    use RefreshDatabase;

    private const LINK = 'https://vendor.example.com/signup?ref=rsg';

    private function clicks(Product $product): int
    {
        return (int) DB::table('products')->where('id', $product->id)->value('referral_clicks');
    }

    public function test_a_referral_product_counts_the_click_and_redirects(): void
    {
        $product = Product::factory()->referral(self::LINK)->create(['slug' => 'try-me']);

        $this->get('/en/go/try-me')
            ->assertStatus(302)
            ->assertRedirect(self::LINK)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->assertSame(1, $this->clicks($product));

        $this->get('/ru/go/try-me')->assertRedirect(self::LINK);

        $this->assertSame(2, $this->clicks($product));
    }

    public function test_a_click_counts_on_one_product_and_does_not_touch_updated_at(): void
    {
        $product = Product::factory()->referral(self::LINK)->create(['slug' => 'try-me', 'updated_at' => '2026-01-01 10:00:00']);
        $other = Product::factory()->referral(self::LINK)->create();

        $this->get('/en/go/try-me')->assertRedirect();

        $this->assertSame('2026-01-01 10:00:00', $product->fresh()->updated_at->format('Y-m-d H:i:s'));
        $this->assertSame(0, $this->clicks($other));
    }

    /**
     * Published, but not eligible for a Try click: the visitor lands on the product page (spec §5.11).
     *
     * @return array<string, array{Closure(): Product}>
     */
    public static function publishedNotEligibleProvider(): array
    {
        $link = self::LINK;

        return [
            'licence resale' => [fn () => Product::factory()->create()],
            'revenue share' => [fn () => Product::factory()->revenueShare()->create()],
            'referral without a link' => [fn () => Product::factory()->referral($link)->create(['referral_url' => null])],
            'referral with an empty link' => [fn () => Product::factory()->referral($link)->create(['referral_url' => ''])],
            'coming soon' => [fn () => Product::factory()->referral($link)->comingSoon()->create()],
        ];
    }

    /**
     * @param  Closure(): Product  $create
     */
    #[DataProvider('publishedNotEligibleProvider')]
    public function test_a_published_product_that_is_not_eligible_goes_to_its_page_without_a_count(Closure $create): void
    {
        $product = $create();

        $this->get('/en/go/'.$product->slug)
            ->assertStatus(302)
            ->assertRedirect(route('products.show', ['slug' => $product->slug]))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->assertSame(0, $this->clicks($product));
    }

    /**
     * @return array<string, array{Closure(): Product}>
     */
    public static function notPublishedProvider(): array
    {
        $link = self::LINK;

        return [
            'draft' => [fn () => Product::factory()->referral($link)->draft()->create()],
            'archived' => [fn () => Product::factory()->referral($link)->archived()->create()],
            'scheduled' => [fn () => Product::factory()->referral($link)->scheduled()->create()],
            'inactive vendor' => [fn () => Product::factory()->referral($link)->create(['vendor_id' => Vendor::factory()->inactive()])],
            'inactive category' => [fn () => Product::factory()->referral($link)->create(['category_id' => Category::factory()->inactive()])],
            'soft deleted' => [function () use ($link) {
                $product = Product::factory()->referral($link)->create();
                $product->delete();

                return $product;
            }],
        ];
    }

    /**
     * @param  Closure(): Product  $create
     */
    #[DataProvider('notPublishedProvider')]
    public function test_an_unpublished_product_is_not_found_and_not_counted(Closure $create): void
    {
        $product = $create();

        $this->get('/en/go/'.$product->slug)->assertNotFound();

        $this->assertSame(0, $this->clicks($product));
    }

    public function test_an_unknown_slug_is_not_found(): void
    {
        $this->get('/en/go/nothing-here')->assertNotFound();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsafeUrlProvider(): array
    {
        return [
            'javascript' => ['javascript:alert(1)'],
            'javascript with slashes' => ['javascript://example.com/%0Aalert(1)'],
            'data' => ['data:text/html;base64,PHNjcmlwdD4='],
            'ftp' => ['ftp://vendor.example.com/file'],
            'file' => ['file:///etc/passwd'],
            'protocol relative' => ['//evil.example.com/x'],
            'relative' => ['/en/solutions'],
            'no host' => ['https:///path'],
            'header injection' => ["https://vendor.example.com/\r\nSet-Cookie: x=1"],
        ];
    }

    #[DataProvider('unsafeUrlProvider')]
    public function test_a_stored_link_that_is_not_http_is_refused_and_goes_to_the_page(string $url): void
    {
        $product = Product::factory()->referral('https://vendor.example.com')->create(['referral_url' => $url]);

        $this->get('/en/go/'.$product->slug)->assertRedirect(route('products.show', ['slug' => $product->slug]));

        $this->assertSame(0, $this->clicks($product));
        $this->assertNull(SafeUrl::http($url));
    }

    public function test_the_card_hides_try_for_a_link_the_redirect_would_refuse(): void
    {
        $this->get('/en/solutions');

        $safe = Product::factory()->referral(self::LINK)->create();
        $unsafe = Product::factory()->referral(self::LINK)->create(['referral_url' => 'ftp://vendor.example.com/file']);

        $this->assertNotNull(ProductCard::for($safe)->tryUrl);
        $this->assertNull(ProductCard::for($unsafe)->tryUrl);
    }

    public function test_http_and_https_are_accepted_in_any_case(): void
    {
        $this->assertSame('http://example.com/a', SafeUrl::http('http://example.com/a'));
        $this->assertSame('HTTPS://Example.com/a', SafeUrl::http(' HTTPS://Example.com/a '));
        $this->assertNull(SafeUrl::http(null));
        $this->assertNull(SafeUrl::http(''));
    }

    public function test_the_column_defaults_to_zero(): void
    {
        $this->assertTrue(Schema::hasColumn('products', 'referral_clicks'));

        $product = Product::factory()->create();

        $this->assertSame(0, $product->fresh()->referral_clicks);
    }

    public function test_the_total_is_not_mass_assignable_and_not_serialized(): void
    {
        $product = Product::factory()->referral(self::LINK)->create();

        $product->fill(['referral_clicks' => 500])->save();

        $this->assertSame(0, $this->clicks($product));
        $this->assertArrayNotHasKey('referral_clicks', $product->fresh()->toArray());
        $this->assertNotContains('referral_clicks', $product->getFillable());
    }

    public function test_admin_sees_the_total_read_only_on_referral_products(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $referral = Product::factory()->referral(self::LINK)->create();
        DB::table('products')->where('id', $referral->id)->update(['referral_clicks' => 1234]);

        Livewire::test(ProductEdit::class, ['product' => $referral])
            ->assertSee('data-referral-clicks', false)
            ->assertSee(__('admin.products.referral_clicks'))
            ->assertSee('1 234')
            ->assertDontSee('wire:model="form.referral_clicks"', false);

        Livewire::test(ProductEdit::class, ['product' => Product::factory()->create()])
            ->assertDontSee('data-referral-clicks', false);
    }

    public function test_saving_the_form_keeps_the_total_even_after_new_clicks(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = Product::factory()->referral(self::LINK)->create(['slug' => 'try-me']);
        DB::table('products')->where('id', $product->id)->update(['referral_clicks' => 40]);

        $form = Livewire::test(ProductEdit::class, ['product' => $product]);

        // A click lands while the admin has the form open.
        $this->get('/en/go/try-me')->assertRedirect(self::LINK);

        $form->set('form.name', 'Renamed')->call('save')->assertHasNoErrors();

        $this->assertSame('Renamed', $product->fresh()->name);
        $this->assertSame(41, $this->clicks($product));
    }
}
