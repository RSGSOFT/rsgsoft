<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum Deployment: string
{
    use HasValues;

    case Cloud = 'cloud';
    case OnPremise = 'on_premise';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return __('enums.deployment.'.$this->value);
    }
}
