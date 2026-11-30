<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Sort orders of the solutions list. Featured is the default and stays out of the URL.
 */
enum SolutionSort: string
{
    use HasValues;

    case Featured = 'featured';
    case Name = 'name';
    case Price = 'price';

    public function label(): string
    {
        return __('catalog.sort.'.$this->value);
    }
}
