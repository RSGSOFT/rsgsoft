<?php

namespace App\Services;

use App\Enums\Currency;
use App\Enums\EditionPriceDisplay;
use App\Enums\LicenseType;
use App\Enums\PricePeriod;
use App\Enums\PriceTagType;
use App\Enums\ProductPriceDisplay;
use App\Enums\ProductStatus;
use App\Models\Edition;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Decides what price to show for a product or an edition.
 *
 * Rules:
 * - on_request -> "Price on request".
 * - from_price -> "from {amount} / {period}"; exact (editions) -> "{amount} / {period}".
 * - from_price or exact without a price, or with a price <= 0, falls back to
 *   on_request and logs a warning.
 * - free editions (license_type free) always show "Free", whatever the price fields say.
 * - hidden (products) -> nothing.
 * - coming_soon products never show a price (hidden).
 */
class PriceFormatter
{
    public function forProduct(Product $product): PriceTag
    {
        if ($product->status === ProductStatus::ComingSoon) {
            return PriceTag::hidden();
        }

        return match ($product->price_display ?? ProductPriceDisplay::OnRequest) {
            ProductPriceDisplay::Hidden => PriceTag::hidden(),
            ProductPriceDisplay::OnRequest => PriceTag::onRequest(),
            ProductPriceDisplay::FromPrice => $this->priced(
                PriceTagType::From,
                $product->price_from,
                $product->currency,
                $product->price_period,
                $product,
            ),
        };
    }

    public function forEdition(Edition $edition): PriceTag
    {
        if ($edition->license_type === LicenseType::Free) {
            return PriceTag::free();
        }

        return match ($edition->price_display ?? EditionPriceDisplay::OnRequest) {
            EditionPriceDisplay::OnRequest => PriceTag::onRequest(),
            EditionPriceDisplay::FromPrice => $this->priced(
                PriceTagType::From,
                $edition->price,
                $edition->currency,
                $edition->price_period,
                $edition,
            ),
            EditionPriceDisplay::Exact => $this->priced(
                PriceTagType::Exact,
                $edition->price,
                $edition->currency,
                $edition->price_period,
                $edition,
            ),
        };
    }

    private function priced(
        PriceTagType $type,
        ?string $amount,
        ?Currency $currency,
        ?PricePeriod $period,
        Model $source,
    ): PriceTag {
        if ($amount === null || $currency === null || (float) $amount <= 0) {
            Log::warning('Price display needs a positive price but none is set; showing "on request" instead.', [
                'model' => $source::class,
                'id' => $source->getKey(),
            ]);

            return PriceTag::onRequest();
        }

        return new PriceTag($type, $amount, $currency, $period);
    }
}
