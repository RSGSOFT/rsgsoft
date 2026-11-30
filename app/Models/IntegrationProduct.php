<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\Translatable\HasTranslations;

/**
 * Pivot between products and integrations with a translatable note.
 */
class IntegrationProduct extends Pivot
{
    use HasTranslations;

    protected $table = 'integration_product';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    public array $translatable = ['note'];
}
