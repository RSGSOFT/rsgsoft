<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum LicenseType: string
{
    use HasValues;

    case Subscription = 'subscription';
    case Perpetual = 'perpetual';
    case Free = 'free';

    public function label(): string
    {
        return __('enums.license_type.'.$this->value);
    }
}
