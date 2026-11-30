<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum LeadType: string
{
    use HasValues;

    case Demo = 'demo';
    case Price = 'price';
    case Consultation = 'consultation';
    case StartupPilot = 'startup_pilot';
    case Contact = 'contact';

    public function label(): string
    {
        return __('enums.lead_type.'.$this->value);
    }
}
