<?php

namespace App\Models;

use App\Enums\FeatureValue;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\Translatable\HasTranslations;

/**
 * Value of one feature for one product. A missing row means "unknown".
 */
class FeatureProduct extends Pivot
{
    use HasTranslations;

    protected $table = 'feature_product';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    public array $translatable = ['note'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => FeatureValue::class,
        ];
    }
}
