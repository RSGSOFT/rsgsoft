<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum IntegrationType: string
{
    use HasValues;

    case Accounting = 'accounting';
    case Fiscal = 'fiscal';
    case Payment = 'payment';
    case Marketplace = 'marketplace';
    case Delivery = 'delivery';
    case Bank = 'bank';
    case Other = 'other';

    public function label(): string
    {
        return __('enums.integration_type.'.$this->value);
    }
}
