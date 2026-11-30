<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * How RSG SOFT earns on a product: a referral link to the vendor, reselling licences,
 * or a share of the customer's payments.
 */
enum SalesModel: string
{
    use HasValues;

    case Referral = 'referral';
    case LicenseResale = 'license_resale';
    case RevenueShare = 'revenue_share';

    public function label(): string
    {
        return __('enums.sales_model.'.$this->value);
    }
}
