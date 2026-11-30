<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Publishable status of a startup project. config/startup.php holds the string value; x-status-pill renders the label.
 */
enum StartupProjectStatus: string
{
    use HasValues;

    case Idea = 'idea';
    case InDevelopment = 'in_development';
    case Pilot = 'pilot';
    case Live = 'live';

    public function label(): string
    {
        return __('ui.status.'.$this->value);
    }
}
