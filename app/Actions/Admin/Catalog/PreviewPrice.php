<?php

namespace App\Actions\Admin\Catalog;

use App\Enums\Currency;
use App\Enums\EditionPriceDisplay;
use App\Enums\LicenseType;
use App\Enums\PricePeriod;
use App\Enums\ProductPriceDisplay;
use App\Enums\ProductStatus;
use App\Models\Edition;
use App\Models\Product;
use App\Services\PriceFormatter;
use App\Services\PriceTag;

/**
 * Live price text for the admin product form, built with the same PriceFormatter as the public site.
 *
 * Unsaved form values are put on unsaved models. When a price is needed but missing,
 * the preview shows the "on request" fallback with a hint instead of asking the
 * formatter (which would log a warning on every keystroke).
 */
class PreviewPrice
{
    public function __construct(private PriceFormatter $formatter) {}

    /**
     * @param  array<string, mixed>  $values  product form values (status, price_display, price_from, currency, price_period)
     * @return array{text: string, hint: ?string}
     */
    public function forProduct(array $values): array
    {
        if (ProductStatus::tryFrom((string) ($values['status'] ?? '')) === ProductStatus::ComingSoon) {
            return $this->comingSoon();
        }

        $display = ProductPriceDisplay::tryFrom((string) ($values['price_display'] ?? '')) ?? ProductPriceDisplay::OnRequest;
        $amount = $this->amount($values['price_from'] ?? null);

        if ($display === ProductPriceDisplay::FromPrice && $amount === null) {
            return $this->missingPrice();
        }

        $product = new Product;
        $product->status = ProductStatus::tryFrom((string) ($values['status'] ?? '')) ?? ProductStatus::Draft;
        $product->price_display = $display;
        $product->price_from = $amount;
        $product->currency = Currency::tryFrom((string) ($values['currency'] ?? '')) ?? Currency::Uzs;
        $product->price_period = PricePeriod::tryFrom((string) ($values['price_period'] ?? ''));

        return $this->fromTag($this->formatter->forProduct($product));
    }

    /**
     * @param  array<string, mixed>  $values  one edition row of the form
     * @return array{text: string, hint: ?string}
     */
    public function forEdition(array $values, ?string $productStatus): array
    {
        if (ProductStatus::tryFrom((string) $productStatus) === ProductStatus::ComingSoon) {
            return $this->comingSoon();
        }

        $license = LicenseType::tryFrom((string) ($values['license_type'] ?? '')) ?? LicenseType::Subscription;
        $display = EditionPriceDisplay::tryFrom((string) ($values['price_display'] ?? '')) ?? EditionPriceDisplay::OnRequest;
        $amount = $this->amount($values['price'] ?? null);

        if ($license !== LicenseType::Free && $display !== EditionPriceDisplay::OnRequest && $amount === null) {
            return $this->missingPrice();
        }

        $edition = new Edition;
        $edition->license_type = $license;
        $edition->price_display = $display;
        $edition->price = $amount;
        $edition->currency = Currency::tryFrom((string) ($values['currency'] ?? '')) ?? Currency::Uzs;
        $edition->price_period = PricePeriod::tryFrom((string) ($values['price_period'] ?? ''));

        return $this->fromTag($this->formatter->forEdition($edition));
    }

    /**
     * A positive numeric amount, or null.
     */
    private function amount(mixed $value): ?string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return is_numeric($value) && (float) $value > 0 ? $value : null;
    }

    /**
     * @return array{text: string, hint: ?string}
     */
    private function fromTag(PriceTag $tag): array
    {
        if ($tag->isHidden()) {
            return ['text' => __('admin.products.price_hidden'), 'hint' => __('admin.products.price_hidden_hint')];
        }

        return ['text' => (string) $tag->text(), 'hint' => null];
    }

    /**
     * @return array{text: string, hint: ?string}
     */
    private function comingSoon(): array
    {
        return ['text' => __('admin.products.price_hidden'), 'hint' => __('admin.products.price_hidden_coming_soon')];
    }

    /**
     * @return array{text: string, hint: ?string}
     */
    private function missingPrice(): array
    {
        return ['text' => (string) PriceTag::onRequest()->text(), 'hint' => __('admin.products.price_missing')];
    }
}
