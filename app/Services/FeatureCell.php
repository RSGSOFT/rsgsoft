<?php

namespace App\Services;

use App\Enums\FeatureValue;
use App\Models\FeatureProduct;

/**
 * One product's value for one feature. A null value means "unknown"
 * (no feature_product row) and must never be shown as "no".
 */
final readonly class FeatureCell
{
    public function __construct(
        public ?FeatureValue $value,
        public ?FeatureProduct $pivot = null,
    ) {}

    public static function unknown(): self
    {
        return new self(null);
    }

    public function isUnknown(): bool
    {
        return $this->value === null;
    }

    public function is(FeatureValue $value): bool
    {
        return $this->value === $value;
    }

    /**
     * Translated label; "—" for unknown.
     */
    public function label(): string
    {
        return $this->value?->label() ?? FeatureValue::unknownLabel();
    }

    /**
     * Translated note from the pivot row, or null.
     */
    public function note(?string $locale = null): ?string
    {
        if ($this->pivot === null) {
            return null;
        }

        $note = $this->pivot->getTranslation('note', $locale ?? app()->getLocale());

        return blank($note) ? null : $note;
    }
}
