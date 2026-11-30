<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum StoresCount: string
{
    use HasValues;

    case One = '1';
    case TwoToFive = '2-5';
    case SixToTwenty = '6-20';
    case MoreThanTwenty = '20+';

    public function label(): string
    {
        return __('enums.stores_count.'.$this->value);
    }
}
