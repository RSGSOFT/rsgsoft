<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum Currency: string
{
    use HasValues;

    case Uzs = 'UZS';
    case Usd = 'USD';

    public function label(): string
    {
        return __('enums.currency.'.$this->value);
    }
}
