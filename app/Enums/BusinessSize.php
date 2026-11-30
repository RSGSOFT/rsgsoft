<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum BusinessSize: string
{
    use HasValues;

    case Micro = 'micro';
    case Small = 'small';
    case Medium = 'medium';
    case Enterprise = 'enterprise';

    public function label(): string
    {
        return __('enums.business_size.'.$this->value);
    }
}
