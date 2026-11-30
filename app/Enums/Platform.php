<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum Platform: string
{
    use HasValues;

    case Windows = 'windows';
    case Macos = 'macos';
    case Linux = 'linux';
    case Android = 'android';
    case Ios = 'ios';
    case Web = 'web';

    public function label(): string
    {
        return __('enums.platform.'.$this->value);
    }
}
