<?php

namespace App\Enums\Concerns;

/**
 * Helpers shared by string-backed enums.
 */
trait HasValues
{
    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
