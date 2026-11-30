<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum ProductStatus: string
{
    use HasValues;

    case Draft = 'draft';
    case Active = 'active';
    case ComingSoon = 'coming_soon';
    case Archived = 'archived';

    public function label(): string
    {
        return __('enums.product_status.'.$this->value);
    }

    /**
     * Statuses that may appear on the public site.
     *
     * @return list<self>
     */
    public static function publicCases(): array
    {
        return [self::Active, self::ComingSoon];
    }

    public function isPublic(): bool
    {
        return in_array($this, self::publicCases(), true);
    }
}
