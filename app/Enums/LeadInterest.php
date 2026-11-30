<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * "What are you interested in?" on the general contact form. It is not stored: it decides the lead type and is
 * written at the top of the lead message.
 */
enum LeadInterest: string
{
    use HasValues;

    case Software = 'software';
    case Development = 'development';
    case AutoId = 'auto_id';
    case Support = 'support';
    case StartupPilot = 'startup_pilot';

    /**
     * The explicit locale is for text the team reads, which is always English.
     */
    public function label(?string $locale = null): string
    {
        return __('lead_form.interest.'.$this->value, [], $locale);
    }

    public function leadType(): LeadType
    {
        return match ($this) {
            self::Software => LeadType::Consultation,
            self::Development, self::AutoId, self::Support => LeadType::Contact,
            self::StartupPilot => LeadType::StartupPilot,
        };
    }
}
