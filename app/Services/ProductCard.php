<?php

namespace App\Services;

use App\Enums\LeadType;
use App\Models\Product;
use App\Support\LeadLink;
use App\Support\LocalizedText;
use App\Support\Thumbnail;

/**
 * Card summary: everything x-product-card shows that needs a rule, so the rules live here and not in Blade.
 *
 * The card uses the product-level price only (never editions), and a coming_soon product has no price here,
 * whatever its price fields hold. The sales model is not exposed: its only public trace is $tryUrl.
 * Load products with the forCard() scope.
 */
final readonly class ProductCard
{
    public function __construct(
        public bool $comingSoon,
        public PriceTag $price,
        public ?string $priceText,
        public ?string $leadUrl,
        public ?string $tryUrl,
        public ?string $tagline,
        public ?string $taglineLocale,
        public ?string $imageUrl,
        public ?string $imageSrcset,
        public ?string $vendorLogoUrl,
    ) {}

    public static function for(Product $product): self
    {
        $comingSoon = $product->isComingSoon();
        $price = $comingSoon ? PriceTag::hidden() : app(PriceFormatter::class)->forProduct($product);
        [$tagline, $taglineLocale] = LocalizedText::first($product, 'tagline');
        $imagePath = $product->mainImage?->path;

        return new self(
            $comingSoon,
            $price,
            $price->text(),
            self::leadUrl($product, $price, $comingSoon),
            self::tryUrl($product),
            $tagline,
            $taglineLocale,
            Thumbnail::url($imagePath, 480),
            Thumbnail::srcset($imagePath),
            Thumbnail::url($product->vendor?->logo, 360),
        );
    }

    /**
     * Hidden price: a coming_soon card asks about the product, an active one requests the price.
     */
    private static function leadUrl(Product $product, PriceTag $price, bool $comingSoon): ?string
    {
        if (! $price->isHidden()) {
            return null;
        }

        return $comingSoon
            ? LeadLink::to(LeadType::Consultation, 'card_ask', $product)
            : LeadLink::to(LeadType::Price, 'card_price', $product);
    }

    private static function tryUrl(Product $product): ?string
    {
        return $product->referralTarget() === null ? null : route('products.go', ['slug' => $product->slug]);
    }
}
