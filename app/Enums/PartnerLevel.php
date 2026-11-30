<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum PartnerLevel: string
{
    use HasValues;

    case OwnProduct = 'own_product';
    case CertifiedPartner = 'certified_partner';
    case Reseller = 'reseller';
    case Referral = 'referral';

    public function label(): string
    {
        return __('enums.partner_level.'.$this->value);
    }
}
