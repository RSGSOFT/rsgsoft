<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * What the site shows in place of a price. Derived by App\Services\PriceFormatter
 * from a product's or edition's price_display; not stored in the database.
 */
enum PriceTagType: string
{
    use HasValues;

    case OnRequest = 'on_request';
    case From = 'from';
    case Exact = 'exact';
    case Hidden = 'hidden';
    case Free = 'free';
}
