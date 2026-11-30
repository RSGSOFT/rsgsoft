<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum ProductPriceDisplay: string
{
    use HasValues;

    case OnRequest = 'on_request';
    case FromPrice = 'from_price';
    case Hidden = 'hidden';

    public function label(): string
    {
        return __('enums.price_display.'.$this->value);
    }
}
