<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\EditionPriceDisplay;
use App\Enums\LicenseType;
use App\Enums\PricePeriod;
use Database\Factories\EditionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * A plan of a product. `includes` is translatable and holds a list of short
 * lines per locale, e.g. ['en' => ['Line 1', 'Line 2'], 'ru' => [...]].
 * `limits` holds nullable ints: users, stores, terminals.
 */
#[Fillable([
    'product_id', 'name', 'slug', 'description', 'includes', 'license_type',
    'price_display', 'price', 'currency', 'price_period', 'limits',
    'is_recommended', 'sort_order',
])]
class Edition extends Model
{
    /** @use HasFactory<EditionFactory> */
    use HasFactory, HasTranslations;

    /**
     * Keys allowed in the `limits` JSON.
     *
     * @var list<string>
     */
    public const LIMIT_KEYS = ['users', 'stores', 'terminals'];

    /**
     * @var list<string>
     */
    public array $translatable = ['description', 'includes'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'price_display' => 'on_request',
        'currency' => 'UZS',
        'is_recommended' => false,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'license_type' => LicenseType::class,
            'price_display' => EditionPriceDisplay::class,
            'price' => 'decimal:2',
            'currency' => Currency::class,
            'price_period' => PricePeriod::class,
            'limits' => 'array',
            'is_recommended' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * Value of one limit (users, stores, terminals); null means unlimited or not stated.
     */
    public function limit(string $key): ?int
    {
        $value = $this->limits[$key] ?? null;

        return $value === null ? null : (int) $value;
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }
}
