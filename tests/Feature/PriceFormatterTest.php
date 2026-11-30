<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\LicenseType;
use App\Enums\PricePeriod;
use App\Enums\PriceTagType;
use App\Enums\ProductPriceDisplay;
use App\Models\Edition;
use App\Models\Product;
use App\Services\PriceFormatter;
use App\Services\PriceTag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PriceFormatterTest extends TestCase
{
    use RefreshDatabase;

    private PriceFormatter $formatter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->formatter = new PriceFormatter;
    }

    public function test_product_on_request(): void
    {
        $tag = $this->formatter->forProduct(Product::factory()->make());

        $this->assertSame(PriceTagType::OnRequest, $tag->type);
        $this->assertSame('Price on request', $tag->text('en'));
        $this->assertSame('Цена по запросу', $tag->text('ru'));
        $this->assertSame('Narxi soʻrov boʻyicha', $tag->text('uz'));
    }

    public function test_product_from_price_in_uzs_per_month(): void
    {
        $tag = $this->formatter->forProduct(Product::factory()->fromPrice('1200000')->make());

        $this->assertSame(PriceTagType::From, $tag->type);
        $this->assertSame('1200000.00', $tag->amount);
        $this->assertSame("from 1\u{00A0}200\u{00A0}000 UZS / month", $tag->text('en'));
        $this->assertSame("от 1\u{00A0}200\u{00A0}000 сум / месяц", $tag->text('ru'));
        $this->assertSame("1\u{00A0}200\u{00A0}000 soʻm / oy dan", $tag->text('uz'));
    }

    public function test_product_from_price_in_usd_without_period(): void
    {
        $tag = $this->formatter->forProduct(
            Product::factory()->fromPrice('1200', Currency::Usd, null)->make(),
        );

        $this->assertSame('from $1,200', $tag->text('en'));
        $this->assertSame('$1,200', $tag->formattedAmount('en'));
    }

    public function test_usd_keeps_cents_when_present(): void
    {
        $tag = new PriceTag(PriceTagType::Exact, '19.90', Currency::Usd, PricePeriod::Year);

        $this->assertSame('$19.90 / year', $tag->text('en'));
    }

    public function test_product_from_price_without_amount_falls_back_to_on_request(): void
    {
        Log::spy();

        $product = Product::factory()->make([
            'price_display' => ProductPriceDisplay::FromPrice,
            'price_from' => null,
        ]);

        $tag = $this->formatter->forProduct($product);

        $this->assertTrue($tag->isOnRequest());
        $this->assertSame('Price on request', $tag->text('en'));
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_product_hidden_price_shows_nothing(): void
    {
        $tag = $this->formatter->forProduct(Product::factory()->priceHidden()->make());

        $this->assertTrue($tag->isHidden());
        $this->assertNull($tag->text('en'));
    }

    public function test_coming_soon_product_never_shows_a_price(): void
    {
        $tag = $this->formatter->forProduct(Product::factory()->comingSoon()->fromPrice('1000')->make());

        $this->assertTrue($tag->isHidden());
        $this->assertNull($tag->text());
    }

    public function test_edition_on_request(): void
    {
        $tag = $this->formatter->forEdition(Edition::factory()->make());

        $this->assertTrue($tag->isOnRequest());
        $this->assertSame('Price on request', $tag->text('en'));
    }

    public function test_edition_from_price(): void
    {
        $tag = $this->formatter->forEdition(Edition::factory()->fromPrice('500000', Currency::Uzs, PricePeriod::Year)->make());

        $this->assertSame(PriceTagType::From, $tag->type);
        $this->assertSame("from 500\u{00A0}000 UZS / year", $tag->text('en'));
    }

    public function test_edition_exact_price(): void
    {
        $tag = $this->formatter->forEdition(Edition::factory()->exact('1200000', Currency::Uzs, PricePeriod::Month)->make());

        $this->assertSame(PriceTagType::Exact, $tag->type);
        $this->assertSame("1\u{00A0}200\u{00A0}000 UZS / month", $tag->text('en'));
        $this->assertSame("1\u{00A0}200\u{00A0}000 сум / месяц", $tag->text('ru'));
        $this->assertSame("1\u{00A0}200\u{00A0}000 soʻm / oy", $tag->text('uz'));
    }

    public function test_edition_exact_one_time_license(): void
    {
        $tag = $this->formatter->forEdition(Edition::factory()->exact('300', Currency::Usd, PricePeriod::OneTime)->make());

        $this->assertSame('$300 / one-time license', $tag->text('en'));
    }

    public function test_edition_exact_or_from_without_price_falls_back_to_on_request(): void
    {
        Log::spy();

        $exact = $this->formatter->forEdition(Edition::factory()->exact()->make(['price' => null]));
        $from = $this->formatter->forEdition(Edition::factory()->fromPrice()->make(['price' => null]));

        $this->assertTrue($exact->isOnRequest());
        $this->assertTrue($from->isOnRequest());
        Log::shouldHaveReceived('warning')->twice();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nonPositivePriceProvider(): array
    {
        return [
            'zero' => ['0'],
            'negative' => ['-100'],
        ];
    }

    #[DataProvider('nonPositivePriceProvider')]
    public function test_product_from_price_with_non_positive_price_falls_back_to_on_request(string $price): void
    {
        Log::spy();

        $tag = $this->formatter->forProduct(Product::factory()->fromPrice($price)->make());

        $this->assertTrue($tag->isOnRequest());
        $this->assertSame('Price on request', $tag->text('en'));
        Log::shouldHaveReceived('warning')->once();
    }

    #[DataProvider('nonPositivePriceProvider')]
    public function test_edition_with_non_positive_price_falls_back_to_on_request(string $price): void
    {
        Log::spy();

        $exact = $this->formatter->forEdition(Edition::factory()->exact($price)->make());
        $from = $this->formatter->forEdition(Edition::factory()->fromPrice($price)->make());

        $this->assertTrue($exact->isOnRequest());
        $this->assertTrue($from->isOnRequest());
        Log::shouldHaveReceived('warning')->twice();
    }

    public function test_free_edition_shows_free_whatever_the_price_fields_say(): void
    {
        Log::spy();

        $editions = [
            Edition::factory()->make(['license_type' => LicenseType::Free]),
            Edition::factory()->exact('500000')->make(['license_type' => LicenseType::Free]),
            Edition::factory()->fromPrice('100')->make(['license_type' => LicenseType::Free]),
        ];

        foreach ($editions as $edition) {
            $tag = $this->formatter->forEdition($edition);

            $this->assertSame(PriceTagType::Free, $tag->type);
            $this->assertTrue($tag->isFree());
            $this->assertNull($tag->amount);
        }

        Log::shouldNotHaveReceived('warning');
    }

    public function test_free_edition_with_exact_and_null_price_is_free_without_warning(): void
    {
        Log::spy();

        $tag = $this->formatter->forEdition(
            Edition::factory()->exact()->make(['license_type' => LicenseType::Free, 'price' => null]),
        );

        $this->assertSame(PriceTagType::Free, $tag->type);
        $this->assertSame('Free', $tag->text('en'));
        $this->assertSame('Бесплатно', $tag->text('ru'));
        $this->assertSame('Bepul', $tag->text('uz'));
        Log::shouldNotHaveReceived('warning');
    }

    public function test_text_uses_app_locale_by_default(): void
    {
        app()->setLocale('ru');

        $this->assertSame('Цена по запросу', PriceTag::onRequest()->text());
    }
}
