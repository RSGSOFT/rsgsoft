<?php

namespace Tests\Feature;

use App\Enums\BusinessSize;
use App\Enums\Currency;
use App\Enums\Deployment;
use App\Enums\EditionPriceDisplay;
use App\Enums\FeatureValue;
use App\Enums\IntegrationType;
use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Enums\LicenseType;
use App\Enums\Locale;
use App\Enums\Market;
use App\Enums\PartnerLevel;
use App\Enums\Platform;
use App\Enums\PricePeriod;
use App\Enums\ProductPriceDisplay;
use App\Enums\ProductStatus;
use App\Enums\SalesModel;
use App\Enums\StoresCount;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogEnumsTest extends TestCase
{
    /**
     * @return array<string, array{class-string, list<string>}>
     */
    public static function enumProvider(): array
    {
        return [
            'market' => [Market::class, ['local', 'global']],
            'partner level' => [PartnerLevel::class, ['own_product', 'certified_partner', 'reseller', 'referral']],
            'deployment' => [Deployment::class, ['cloud', 'on_premise', 'hybrid']],
            'platform' => [Platform::class, ['windows', 'macos', 'linux', 'android', 'ios', 'web']],
            'business size' => [BusinessSize::class, ['micro', 'small', 'medium', 'enterprise']],
            'product price display' => [ProductPriceDisplay::class, ['on_request', 'from_price', 'hidden']],
            'edition price display' => [EditionPriceDisplay::class, ['on_request', 'from_price', 'exact']],
            'currency' => [Currency::class, ['UZS', 'USD']],
            'price period' => [PricePeriod::class, ['month', 'year', 'one_time']],
            'product status' => [ProductStatus::class, ['draft', 'active', 'coming_soon', 'archived']],
            'license type' => [LicenseType::class, ['subscription', 'perpetual', 'free']],
            'integration type' => [IntegrationType::class, ['accounting', 'fiscal', 'payment', 'marketplace', 'delivery', 'bank', 'other']],
            'feature value' => [FeatureValue::class, ['yes', 'partial', 'addon', 'no']],
            'lead type' => [LeadType::class, ['demo', 'price', 'consultation', 'startup_pilot', 'contact']],
            'lead status' => [LeadStatus::class, ['new', 'in_progress', 'won', 'lost', 'spam']],
            'stores count' => [StoresCount::class, ['1', '2-5', '6-20', '20+']],
            'sales model' => [SalesModel::class, ['referral', 'license_resale', 'revenue_share']],
        ];
    }

    /**
     * @param  class-string  $enum
     * @param  list<string>  $expected
     */
    #[DataProvider('enumProvider')]
    public function test_enum_values_match_the_spec(string $enum, array $expected): void
    {
        $this->assertSame($expected, $enum::values());
    }

    /**
     * @param  class-string  $enum
     */
    #[DataProvider('enumProvider')]
    public function test_every_case_has_a_label_in_every_locale(string $enum): void
    {
        foreach (Locale::values() as $locale) {
            app()->setLocale($locale);

            foreach ($enum::cases() as $case) {
                $label = $case->label();

                $this->assertNotSame('', $label);
                $this->assertStringNotContainsString('enums.', $label, "Missing {$locale} label for ".$enum.'::'.$case->name);
            }
        }
    }

    public function test_feature_value_has_an_unknown_label_that_is_not_no(): void
    {
        foreach (Locale::values() as $locale) {
            app()->setLocale($locale);

            $this->assertSame('—', FeatureValue::unknownLabel());
            $this->assertNotSame(FeatureValue::No->label(), FeatureValue::unknownLabel());
        }
    }

    public function test_only_active_and_coming_soon_are_public(): void
    {
        $this->assertSame([ProductStatus::Active, ProductStatus::ComingSoon], ProductStatus::publicCases());
        $this->assertFalse(ProductStatus::Draft->isPublic());
        $this->assertFalse(ProductStatus::Archived->isPublic());
    }
}
