<?php

namespace App\Actions\Catalog;

use App\Models\Product;

/**
 * One click on the Try link of a referral product. Only the per-product total changes: no click rows, no IP, no cookie.
 * Bots that follow the link are counted too, which is accepted for v1 (the total is a rough signal, not billing data).
 */
class RecordReferralClick
{
    /**
     * Counts the click and returns the URL to send the visitor to. Null, with nothing counted, unless
     * the product is published, active and sold by referral with a valid http or https link.
     */
    public function handle(string $slug): ?string
    {
        $product = Product::query()->published()->where('slug', $slug)->first();
        $target = $product?->referralTarget();

        if ($target === null) {
            return null;
        }

        // On the base query, so a click does not touch updated_at. A single UPDATE, so concurrent clicks all count.
        Product::query()->whereKey($product->getKey())->toBase()->increment('referral_clicks');

        return $target;
    }
}
