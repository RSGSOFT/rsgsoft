<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum LeadStatus: string
{
    use HasValues;

    case New = 'new';
    case InProgress = 'in_progress';
    case Won = 'won';
    case Lost = 'lost';
    case Spam = 'spam';

    public function label(): string
    {
        return __('enums.lead_status.'.$this->value);
    }
}
