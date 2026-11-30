<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum FeatureValue: string
{
    use HasValues;

    case Yes = 'yes';
    case Partial = 'partial';
    case Addon = 'addon';
    case No = 'no';

    public function label(): string
    {
        return __('enums.feature_value.'.$this->value);
    }

    /**
     * Label for a product that has no value for a feature (no pivot row).
     * Unknown is never the same as "no".
     */
    public static function unknownLabel(): string
    {
        return __('enums.feature_value.unknown');
    }
}
