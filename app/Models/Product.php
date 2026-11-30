<?php

namespace App\Models;

use App\Enums\BusinessSize;
use App\Enums\Currency;
use App\Enums\Deployment;
use App\Enums\Platform;
use App\Enums\PricePeriod;
use App\Enums\ProductPriceDisplay;
use App\Enums\ProductStatus;
use App\Enums\SalesModel;
use App\Support\SafeUrl;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

/**
 * sales_model, referral_url, referral_clicks, revenue_share_percent and commercial_notes are internal: never
 * serialized. The public site reads the share and notes never, and never prints the sales model or the referral
 * link: its only trace is the Try link to /{locale}/go/{slug}. referral_clicks is not fillable: only
 * App\Actions\Catalog\RecordReferralClick changes it.
 */
#[Fillable([
    'vendor_id', 'category_id', 'name', 'slug', 'tagline', 'description',
    'deployment', 'platforms', 'business_sizes', 'ui_languages',
    'price_display', 'price_from', 'currency', 'price_period',
    'status', 'is_featured', 'video_url', 'brochure', 'website_url',
    'sales_model', 'referral_url', 'revenue_share_percent', 'commercial_notes',
    'meta_title', 'meta_description', 'sort_order', 'published_at',
])]
#[Hidden(['sales_model', 'referral_url', 'referral_clicks', 'revenue_share_percent', 'commercial_notes'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasTranslations, SoftDeletes;

    /**
     * @var list<string>
     */
    public array $translatable = ['tagline', 'description', 'meta_title', 'meta_description'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'price_display' => 'on_request',
        'currency' => 'UZS',
        'status' => 'draft',
        'sales_model' => 'license_resale',
        'is_featured' => false,
        'sort_order' => 0,
    ];

    /**
     * Files of the product, collected right before a force delete (image rows go with the cascade).
     *
     * @var list<string>
     */
    private array $filesToPurge = [];

    /**
     * A soft delete keeps the files so the product can be restored; a force delete removes them.
     */
    protected static function booted(): void
    {
        static::forceDeleting(function (Product $product): void {
            $product->filesToPurge = array_values(array_filter([
                $product->brochure,
                ...$product->images()->pluck('path')->all(),
            ]));
        });

        static::forceDeleted(function (Product $product): void {
            if ($product->filesToPurge !== []) {
                Storage::disk('public')->delete($product->filesToPurge);
            }

            Storage::disk('public')->deleteDirectory('products/'.$product->getKey());
        });
    }

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'deployment' => AsEnumCollection::of(Deployment::class),
            'platforms' => AsEnumCollection::of(Platform::class),
            'business_sizes' => AsEnumCollection::of(BusinessSize::class),
            'ui_languages' => 'array',
            'price_display' => ProductPriceDisplay::class,
            'price_from' => 'decimal:2',
            'currency' => Currency::class,
            'price_period' => PricePeriod::class,
            'status' => ProductStatus::class,
            'sales_model' => SalesModel::class,
            'referral_clicks' => 'integer',
            'revenue_share_percent' => 'decimal:2',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The first image of the gallery, for product cards.
     *
     * @return HasOne<ProductImage, $this>
     */
    public function mainImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }

    /**
     * @return HasMany<Edition, $this>
     */
    public function editions(): HasMany
    {
        return $this->hasMany(Edition::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsToMany<Industry, $this>
     */
    public function industries(): BelongsToMany
    {
        return $this->belongsToMany(Industry::class);
    }

    /**
     * @return BelongsToMany<Integration, $this, IntegrationProduct>
     */
    public function integrations(): BelongsToMany
    {
        return $this->belongsToMany(Integration::class)
            ->using(IntegrationProduct::class)
            ->withPivot('note');
    }

    /**
     * @return BelongsToMany<HardwareType, $this, HardwareTypeProduct>
     */
    public function hardwareTypes(): BelongsToMany
    {
        return $this->belongsToMany(HardwareType::class)
            ->using(HardwareTypeProduct::class)
            ->withPivot('note');
    }

    /**
     * Feature values of this product. A feature without a row here is
     * "unknown", not "no"; use App\Services\FeatureComparison to read values.
     *
     * @return BelongsToMany<Feature, $this, FeatureProduct>
     */
    public function features(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class)
            ->using(FeatureProduct::class)
            ->withPivot('value', 'note');
    }

    /**
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * Products visible on the public site: public status, active vendor,
     * active category (and active parent category, if any), and a publish
     * date that is empty or already reached.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query
            ->whereIn('status', ProductStatus::publicCases())
            ->where(function (Builder $query): void {
                $query->whereNull('published_at')->orWhere('published_at', '<=', now());
            })
            ->whereHas('vendor', fn (Builder $query) => $query->where('is_active', true))
            ->whereHas('category', function (Builder $query): void {
                $query->where('is_active', true)
                    ->where(function (Builder $query): void {
                        $query->whereNull('parent_id')
                            ->orWhereHas('parent', fn (Builder $query) => $query->where('is_active', true));
                    });
            });
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function featured(Builder $query): void
    {
        $query->where('is_featured', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Everything x-product-card reads. No editions: the card shows the product-level price only.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forCard(Builder $query): void
    {
        $query->with(['vendor', 'category', 'mainImage']);
    }

    /**
     * Everything App\Services\ProductPage reads, so its query count does not depend on the data.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forPage(Builder $query): void
    {
        $query->with([
            'vendor',
            'category',
            'images',
            'editions',
            'industries' => fn ($query) => $query->orderBy('industries.sort_order')->orderBy('industries.id'),
            'integrations' => fn ($query) => $query->orderBy('integrations.name'),
            'hardwareTypes' => fn ($query) => $query->orderBy('hardware_types.id'),
            'features.group',
        ]);
    }

    /**
     * Everything App\Services\ComparePage reads. No editions: compare shows the product-level price only.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forCompare(Builder $query): void
    {
        $query->with([
            'vendor',
            'integrations' => fn ($query) => $query->orderBy('integrations.name'),
            'hardwareTypes' => fn ($query) => $query->orderBy('hardware_types.id'),
            'features.group',
        ]);
    }

    /**
     * Products of a category and of its sub-categories.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inCategoryTree(Builder $query, Category $category): void
    {
        $query->where(function (Builder $query) use ($category): void {
            $query->where('category_id', $category->getKey())
                ->orWhereIn('category_id', Category::query()->select('id')->where('parent_id', $category->getKey()));
        });
    }

    public function isPublished(): bool
    {
        return $this->status->isPublic()
            && ($this->published_at === null || $this->published_at->lessThanOrEqualTo(now()));
    }

    public function isComingSoon(): bool
    {
        return $this->status === ProductStatus::ComingSoon;
    }

    /**
     * Where the Try link leads: the referral link of an active referral product, if it is a safe http or https URL.
     * Null means no Try link and no redirect. The caller checks publication through published().
     */
    public function referralTarget(): ?string
    {
        if ($this->status !== ProductStatus::Active || $this->sales_model !== SalesModel::Referral) {
            return null;
        }

        return SafeUrl::http($this->referral_url);
    }
}
