<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum PricePeriod: string
{
    use HasValues;

    case Month = 'month';
    case Year = 'year';
    case OneTime = 'one_time';

    public function label(): string
    {
        return __('enums.price_period.'.$this->value);
    }
}
