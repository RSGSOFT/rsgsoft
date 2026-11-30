<?php

namespace App\Services;

use App\Models\Edition;
use App\Models\Product;
use App\Support\LocalizedText;

/**
 * One plan card of the product page (catalog spec §5.7).
 *
 * On a coming_soon product PriceFormatter::forEdition is never called (it does not look at the product status) and
 * the card keeps only name, description and includes. Editions have no status of their own, so there is no draft
 * edition to filter out. The public properties $comingSoon, $price, $priceText and $leadUrl fit x-price-line's :card.
 */
final readonly class ProductPlan
{
    /**
     * @param  list<string>  $includes
     * @param  list<array{key: string, label: string, value: int}>  $limits  stated limits only
     * @param  array{label: string, href: string}  $cta
     * @param  bool  $recommended  highlight, tag "Recommended" and the only primary button among the plans
     */
    public function __construct(
        public string $name,
        public string $slug,
        public ?string $licenseType,
        public bool $comingSoon,
        public PriceTag $price,
        public ?string $priceText,
        public ?string $description,
        public array $includes,
        public array $limits,
        public array $cta,
        public bool $recommended,
        public ?string $leadUrl = null,
    ) {}

    public static function for(Edition $edition, Product $product, bool $recommended): self
    {
        $comingSoon = $product->isComingSoon();
        $price = $comingSoon ? PriceTag::hidden() : app(PriceFormatter::class)->forEdition($edition);

        return new self(
            $edition->name,
            $edition->slug,
            $comingSoon ? null : $edition->license_type?->label(),
            $comingSoon,
            $price,
            $price->text(),
            LocalizedText::text($edition, 'description'),
            LocalizedText::lines($edition, 'includes'),
            $comingSoon ? [] : self::limits($edition),
            ProductPageCtas::forPlan($product, $edition),
            $recommended,
        );
    }

    /**
     * Null means not stated: it is left out, never shown as 0 or "unlimited".
     *
     * @return list<array{key: string, label: string, value: int}>
     */
    private static function limits(Edition $edition): array
    {
        $limits = [];

        foreach (Edition::LIMIT_KEYS as $key) {
            $value = $edition->limit($key);

            if ($value !== null && $value > 0) {
                $limits[] = ['key' => $key, 'label' => __('catalog.product.limits.'.$key), 'value' => $value];
            }
        }

        return $limits;
    }
}
