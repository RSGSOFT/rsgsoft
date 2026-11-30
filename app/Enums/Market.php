<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum Market: string
{
    use HasValues;

    case Local = 'local';
    case Global = 'global';

    public function label(): string
    {
        return __('enums.market.'.$this->value);
    }
}
