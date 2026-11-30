<?php

namespace App\Support;

use App\Enums\LeadType;
use App\Models\Edition;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Http\Request;

/**
 * What a lead link says about the visitor's request (see LeadLink), checked against the catalog. The query string is
 * visitor input and a stale link must still open the form, so anything unknown or unpublished is dropped, never an
 * error.
 *
 * It reads the database directly, not through CatalogCache: visibility must be exact, and models can't be cached.
 */
readonly class LeadContext
{
    private const SOURCE_PATTERN = '/\A[a-z0-9_]{1,50}\z/';

    private const MAX_SLUG_LENGTH = 255;

    public function __construct(
        public ?LeadType $type = null,
        public ?string $source = null,
        public ?Product $product = null,
        public ?Edition $edition = null,
        public ?Vendor $vendor = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $type = $request->query('type');
        $productSlug = self::slug($request->query('product'));
        $editionSlug = self::slug($request->query('edition'));
        $vendorSlug = self::slug($request->query('vendor'));

        $product = $productSlug === null
            ? null
            : Product::query()->published()->with('vendor')->where('slug', $productSlug)->first();

        $edition = $product === null || $editionSlug === null
            ? null
            : $product->editions()->where('slug', $editionSlug)->first();

        $vendor = match (true) {
            $product !== null => $product->vendor,
            $vendorSlug !== null => Vendor::query()->active()->where('slug', $vendorSlug)->first(),
            default => null,
        };

        return new self(
            type: is_string($type) ? LeadType::tryFrom($type) : null,
            source: self::source($request->query('source')),
            product: $product,
            edition: $edition,
            vendor: $vendor,
        );
    }

    /**
     * The CTA name, or null when it is not one of ours: it only labels a lead, so a bad value is dropped, not refused.
     */
    public static function source(mixed $value): ?string
    {
        return is_string($value) && preg_match(self::SOURCE_PATTERN, $value) === 1 ? $value : null;
    }

    private static function slug(mixed $value): ?string
    {
        $isUsable = is_string($value)
            && $value !== ''
            && strlen($value) <= self::MAX_SLUG_LENGTH
            && mb_check_encoding($value, 'UTF-8');

        return $isUsable ? $value : null;
    }
}
