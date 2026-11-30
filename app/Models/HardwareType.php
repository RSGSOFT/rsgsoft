<?php

namespace App\Models;

use Database\Factories\HardwareTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;

#[Fillable(['name', 'slug'])]
#[WithoutTimestamps]
class HardwareType extends Model
{
    /** @use HasFactory<HardwareTypeFactory> */
    use HasFactory, HasTranslations;

    /**
     * @var list<string>
     */
    public array $translatable = ['name'];

    /**
     * @return BelongsToMany<Product, $this, HardwareTypeProduct>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)
            ->using(HardwareTypeProduct::class)
            ->withPivot('note');
    }
}
