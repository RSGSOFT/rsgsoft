<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\Translatable\HasTranslations;

/**
 * Pivot between products and hardware types with a translatable note
 * (for example, supported models).
 */
class HardwareTypeProduct extends Pivot
{
    use HasTranslations;

    protected $table = 'hardware_type_product';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    public array $translatable = ['note'];
}
