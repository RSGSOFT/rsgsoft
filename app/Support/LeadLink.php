<?php

namespace App\Support;

use App\Enums\LeadType;
use App\Models\Edition;
use App\Models\Product;
use App\Models\Vendor;

/**
 * Every lead CTA of the catalog is a plain link built here: it opens the lead form on the contact page, with the
 * context in the query string. LeadContext reads that context back and checks it against the catalog.
 *
 * Sources are listed in the catalog spec (§2.2), e.g. catalog_empty, catalog_help, card_ask, card_price.
 */
class LeadLink
{
    public static function to(
        LeadType $type,
        string $source,
        Product|string|null $product = null,
        Edition|string|null $edition = null,
        Vendor|string|null $vendor = null,
    ): string {
        return route('contact', array_filter([
            'type' => $type->value,
            'source' => $source,
            'product' => self::slug($product),
            'edition' => self::slug($edition),
            'vendor' => self::slug($vendor),
        ], fn (?string $value): bool => $value !== null && $value !== ''));
    }

    private static function slug(Product|Edition|Vendor|string|null $value): ?string
    {
        return is_object($value) ? $value->slug : $value;
    }
}
