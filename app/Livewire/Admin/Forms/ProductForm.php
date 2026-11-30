<?php

namespace App\Livewire\Admin\Forms;

use App\Enums\BusinessSize;
use App\Enums\Currency;
use App\Enums\Deployment;
use App\Enums\EditionPriceDisplay;
use App\Enums\FeatureValue;
use App\Enums\LicenseType;
use App\Enums\Locale;
use App\Enums\Platform;
use App\Enums\PricePeriod;
use App\Enums\ProductPriceDisplay;
use App\Enums\ProductStatus;
use App\Enums\SalesModel;
use App\Livewire\Admin\Forms\Concerns\HasSlug;
use App\Models\Edition;
use App\Models\Feature;
use App\Models\HardwareType;
use App\Models\Integration;
use App\Models\Product;
use App\Support\Translations;
use BackedEnum;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Product form with all of its tabs: main data, price and editions, feature values,
 * relations (industries, integrations, hardware types), media and the sales model.
 *
 * Every field is validated on the server. Computed values (sort orders from list
 * positions, cleared price fields, free-edition pricing) are set in the payload
 * methods, never taken from input.
 */
class ProductForm extends CatalogForm
{
    use HasSlug;

    public const TAGLINE_MAX = 120;

    public const META_TITLE_MAX = 255;

    public const META_DESCRIPTION_MAX = 500;

    public const NOTE_MAX = 500;

    public const ALT_MAX = 255;

    public const REFERRAL_URL_MAX = 2048;

    public const COMMERCIAL_NOTES_MAX = 2000;

    /**
     * Largest amount a decimal(15,2) column holds without the cents.
     */
    public const PRICE_MAX = 9999999999999;

    public const LIMIT_MAX = 1000000;

    public const EDITIONS_MAX = 20;

    public const IMAGES_MAX = 20;

    public const IMAGE_MAX_KB = 4096;

    public const BROCHURE_MAX_KB = 10240;

    public const IMAGE_MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    public string $name = '';

    public string $vendor_id = '';

    public string $category_id = '';

    /**
     * @var array<string, string>
     */
    public array $tagline = [];

    /**
     * @var array<string, string>
     */
    public array $description = [];

    /**
     * @var list<string>
     */
    public array $deployment = [];

    /**
     * @var list<string>
     */
    public array $platforms = [];

    /**
     * @var list<string>
     */
    public array $business_sizes = [];

    /**
     * Interface languages from the site locales (checkboxes).
     *
     * @var list<string>
     */
    public array $ui_languages = [];

    /**
     * Other interface languages as comma-separated ISO 639 codes, e.g. "kk, tg".
     */
    public string $ui_languages_other = '';

    public string $price_display = 'on_request';

    public string $price_from = '';

    public string $currency = 'UZS';

    public string $price_period = '';

    public string $status = 'draft';

    public bool $is_featured = false;

    public string $video_url = '';

    public string $website_url = '';

    public string $sort_order = '0';

    public string $sales_model = 'license_resale';

    public string $referral_url = '';

    /**
     * Internal: never shown on the public site.
     */
    public string $revenue_share_percent = '';

    /**
     * Internal: never shown on the public site.
     */
    public string $commercial_notes = '';

    /**
     * datetime-local value (Y-m-d\TH:i) in the app timezone, or ''.
     */
    public string $published_at = '';

    /**
     * @var array<string, string>
     */
    public array $meta_title = [];

    /**
     * @var array<string, string>
     */
    public array $meta_description = [];

    /**
     * @var list<string>
     */
    public array $industryIds = [];

    /**
     * @var list<string>
     */
    public array $integrationIds = [];

    /**
     * @var list<string>
     */
    public array $hardwareTypeIds = [];

    /**
     * Pivot notes keyed by integration id: [id => ['note' => [locale => text]]].
     *
     * @var array<int, array{note: array<string, string>}>
     */
    public array $integrationNotes = [];

    /**
     * Pivot notes keyed by hardware type id: [id => ['note' => [locale => text]]].
     *
     * @var array<int, array{note: array<string, string>}>
     */
    public array $hardwareNotes = [];

    /**
     * Feature values keyed by feature id. An empty value means "unknown" (no row is stored).
     *
     * @var array<int, array{value: string, note: array<string, string>}>
     */
    public array $features = [];

    /**
     * Editions in display order.
     *
     * @var list<array<string, mixed>>
     */
    public array $editions = [];

    /**
     * Images in display order; the first one is the main image. Rows have either an id (saved image) or an upload.
     *
     * @var list<array{key: string, id: ?int, upload: ?TemporaryUploadedFile, alt: array<string, string>}>
     */
    public array $images = [];

    /**
     * Files just picked in the upload input; moved into $images once they pass validation.
     *
     * @var array<int, TemporaryUploadedFile>
     */
    public array $newImages = [];

    public ?TemporaryUploadedFile $brochureUpload = null;

    public bool $removeBrochure = false;

    public function fillFrom(?Product $product): void
    {
        $this->tagline = Translations::empty();
        $this->description = Translations::empty();
        $this->meta_title = Translations::empty();
        $this->meta_description = Translations::empty();
        $this->features = $this->emptyFeatureValues();
        $this->integrationNotes = $this->emptyNotes(Integration::query()->pluck('id')->all());
        $this->hardwareNotes = $this->emptyNotes(HardwareType::query()->pluck('id')->all());

        if ($product === null) {
            return;
        }

        $product->loadMissing(['editions', 'images', 'industries', 'integrations', 'hardwareTypes', 'features']);

        $this->name = $product->name;
        $this->slug = $product->slug;
        $this->suggestSlug = false;
        $this->vendor_id = (string) $product->vendor_id;
        $this->category_id = (string) $product->category_id;
        $this->tagline = Translations::forForm($product, 'tagline');
        $this->description = Translations::forForm($product, 'description');
        $this->meta_title = Translations::forForm($product, 'meta_title');
        $this->meta_description = Translations::forForm($product, 'meta_description');
        $this->deployment = $this->enumValues($product->deployment);
        $this->platforms = $this->enumValues($product->platforms);
        $this->business_sizes = $this->enumValues($product->business_sizes);

        $languages = array_values(array_map('strval', $product->ui_languages ?? []));
        $this->ui_languages = array_values(array_intersect(Locale::values(), $languages));
        $this->ui_languages_other = implode(', ', array_diff($languages, Locale::values()));

        $this->price_display = $product->price_display->value;
        $this->price_from = self::amountForForm($product->price_from);
        $this->currency = $product->currency->value;
        $this->price_period = $product->price_period?->value ?? '';
        $this->status = $product->status->value;
        $this->is_featured = $product->is_featured;
        $this->video_url = (string) $product->video_url;
        $this->website_url = (string) $product->website_url;
        $this->sort_order = (string) $product->sort_order;
        $this->published_at = $product->published_at?->format('Y-m-d\TH:i') ?? '';
        $this->sales_model = $product->sales_model->value;
        $this->referral_url = (string) $product->referral_url;
        $this->revenue_share_percent = self::amountForForm($product->revenue_share_percent);
        $this->commercial_notes = (string) $product->commercial_notes;

        $this->industryIds = $product->industries->pluck('id')->map(fn (int $id): string => (string) $id)->all();
        $this->integrationIds = $product->integrations->pluck('id')->map(fn (int $id): string => (string) $id)->all();
        $this->hardwareTypeIds = $product->hardwareTypes->pluck('id')->map(fn (int $id): string => (string) $id)->all();

        foreach ($product->integrations as $integration) {
            $this->integrationNotes[$integration->getKey()] = ['note' => Translations::forForm($integration->pivot, 'note')];
        }

        foreach ($product->hardwareTypes as $hardwareType) {
            $this->hardwareNotes[$hardwareType->getKey()] = ['note' => Translations::forForm($hardwareType->pivot, 'note')];
        }

        foreach ($product->features as $feature) {
            $this->features[$feature->getKey()] = [
                'value' => $feature->pivot->value?->value ?? '',
                'note' => Translations::forForm($feature->pivot, 'note'),
            ];
        }

        $this->editions = $product->editions->map(fn (Edition $edition): array => $this->editionRow($edition))->values()->all();

        $this->images = $product->images->map(fn ($image): array => [
            'key' => 'i'.$image->getKey(),
            'id' => (int) $image->getKey(),
            'upload' => null,
            'alt' => Translations::forForm($image, 'alt'),
        ])->values()->all();
    }

    /**
     * Fills blank edition slugs from their names, then validates.
     */
    public function validateFor(?int $recordId): array
    {
        foreach ($this->editions as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $slug = trim((string) ($row['slug'] ?? ''));
            $this->editions[$index]['slug'] = $slug === '' ? Str::slug((string) ($row['name'] ?? '')) : $slug;
        }

        return parent::validateFor($recordId);
    }

    public function rules(): array
    {
        $currentCategoryId = $this->recordId === null
            ? null
            : Product::withTrashed()->whereKey($this->recordId)->value('category_id');

        return [
            'name' => ['required', 'string', 'max:'.self::NAME_MAX],
            'slug' => $this->slugRules('products', $this->recordId),
            'vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(function ($query) use ($currentCategoryId): void {
                    $query->where('is_active', true);

                    if ($currentCategoryId !== null) {
                        $query->orWhere('id', $currentCategoryId);
                    }
                }),
            ],
            ...$this->translatableRules('tagline', false, self::TAGLINE_MAX),
            ...$this->translatableRules('description', false, self::TEXT_MAX),
            'deployment' => ['array'],
            'deployment.*' => ['distinct', Rule::enum(Deployment::class)],
            'platforms' => ['array'],
            'platforms.*' => ['distinct', Rule::enum(Platform::class)],
            'business_sizes' => ['array'],
            'business_sizes.*' => ['distinct', Rule::enum(BusinessSize::class)],
            'ui_languages' => ['array'],
            'ui_languages.*' => ['distinct', Rule::in(Locale::values())],
            'ui_languages_other' => ['nullable', 'string', 'max:100', 'regex:/^\s*[A-Za-z]{2,3}(\s*,\s*[A-Za-z]{2,3})*\s*,?\s*$/'],
            'price_display' => ['required', Rule::enum(ProductPriceDisplay::class)],
            'price_from' => ['exclude_unless:price_display,from_price', ...$this->priceRules()],
            'currency' => ['required', Rule::enum(Currency::class)],
            'price_period' => ['exclude_unless:price_display,from_price', 'required', Rule::enum(PricePeriod::class)],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'is_featured' => ['boolean'],
            'video_url' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'website_url' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'sort_order' => $this->sortOrderRules(),
            'published_at' => ['nullable', 'date'],
            'sales_model' => ['required', Rule::enum(SalesModel::class)],
            'referral_url' => ['exclude_unless:sales_model,referral', 'required', 'string', 'max:'.self::REFERRAL_URL_MAX, 'url:http,https'],
            'revenue_share_percent' => ['exclude_unless:sales_model,revenue_share', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'commercial_notes' => ['nullable', 'string', 'max:'.self::COMMERCIAL_NOTES_MAX],
            ...$this->translatableRules('meta_title', false, self::META_TITLE_MAX),
            ...$this->translatableRules('meta_description', false, self::META_DESCRIPTION_MAX),

            'industryIds' => ['array'],
            'industryIds.*' => ['integer', 'distinct', Rule::exists('industries', 'id')],
            'integrationIds' => ['array'],
            'integrationIds.*' => ['integer', 'distinct', Rule::exists('integrations', 'id')],
            'hardwareTypeIds' => ['array'],
            'hardwareTypeIds.*' => ['integer', 'distinct', Rule::exists('hardware_types', 'id')],
            'integrationNotes' => ['array'],
            ...$this->translatableRules('integrationNotes.*.note', false, self::NOTE_MAX),
            'hardwareNotes' => ['array'],
            ...$this->translatableRules('hardwareNotes.*.note', false, self::NOTE_MAX),

            'features' => ['array', $this->knownFeaturesRule()],
            'features.*' => ['array'],
            'features.*.value' => ['nullable', Rule::enum(FeatureValue::class)],
            ...$this->translatableRules('features.*.note', false, self::NOTE_MAX),

            'editions' => ['array', 'max:'.self::EDITIONS_MAX],
            'editions.*' => ['array'],
            'editions.*.id' => ['nullable', 'integer', 'distinct', Rule::exists('editions', 'id')->where('product_id', $this->recordId ?? 0)],
            'editions.*.name' => ['required', 'string', 'max:'.self::NAME_MAX],
            'editions.*.slug' => ['required', 'string', 'max:255', 'regex:'.self::slugPattern(), 'distinct'],
            ...$this->translatableRules('editions.*.description', false, self::TEXT_MAX),
            ...$this->translatableRules('editions.*.includes', false, self::TEXT_MAX),
            'editions.*.license_type' => ['required', Rule::enum(LicenseType::class)],
            'editions.*.price_display' => ['required', Rule::enum(EditionPriceDisplay::class)],
            'editions.*.price' => [
                'exclude_if:editions.*.license_type,free',
                'exclude_if:editions.*.price_display,on_request',
                ...$this->priceRules(),
            ],
            'editions.*.currency' => ['required', Rule::enum(Currency::class)],
            'editions.*.price_period' => [
                'exclude_if:editions.*.license_type,free',
                'exclude_if:editions.*.price_display,on_request',
                'required',
                Rule::enum(PricePeriod::class),
            ],
            'editions.*.limits' => ['array'],
            ...collect(Edition::LIMIT_KEYS)->mapWithKeys(fn (string $key): array => [
                'editions.*.limits.'.$key => ['nullable', 'integer', 'min:1', 'max:'.self::LIMIT_MAX],
            ])->all(),
            'editions.*.is_recommended' => ['boolean'],

            'images' => ['array', 'max:'.self::IMAGES_MAX],
            'images.*' => ['array'],
            'images.*.id' => ['nullable', 'integer', 'distinct', Rule::exists('product_images', 'id')->where('product_id', $this->recordId ?? 0)],
            'images.*.upload' => ['nullable', 'required_without:images.*.id', ...self::imageRules()],
            ...$this->translatableRules('images.*.alt', false, self::ALT_MAX),
            'newImages' => ['array'],
            'newImages.*' => self::imageRules(),
            'brochureUpload' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.self::BROCHURE_MAX_KB],
            'removeBrochure' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'ui_languages_other.regex' => __('admin.products.errors.ui_languages_other'),
            'editions.*.slug.regex' => __('admin.common.slug_format'),
            'editions.*.slug.distinct' => __('admin.products.errors.edition_slug_distinct'),
            'price_from.required' => __('admin.products.errors.price_required'),
            'price_period.required' => __('admin.products.errors.period_required'),
            'editions.*.price.required' => __('admin.products.errors.price_required'),
            'editions.*.price_period.required' => __('admin.products.errors.period_required'),
            'images.*.upload.required_without' => __('admin.products.errors.image_missing'),
            'referral_url.required' => __('admin.products.errors.referral_url_required'),
        ];
    }

    public function validationAttributes(): array
    {
        return [
            ...parent::validationAttributes(),
            'name' => __('admin.common.field_name'),
            'vendor_id' => __('admin.products.vendor'),
            'category_id' => __('admin.products.category'),
            ...$this->translatableAttributes('tagline', __('admin.products.tagline')),
            ...$this->translatableAttributes('description', __('admin.common.field_description')),
            'deployment.*' => __('admin.products.deployment'),
            'platforms.*' => __('admin.products.platforms'),
            'business_sizes.*' => __('admin.products.business_sizes'),
            'ui_languages.*' => __('admin.products.ui_languages'),
            'ui_languages_other' => __('admin.products.ui_languages_other'),
            'price_display' => __('admin.products.price_display'),
            'price_from' => __('admin.products.price_from'),
            'currency' => __('admin.products.currency'),
            'price_period' => __('admin.products.price_period'),
            'status' => __('admin.products.status'),
            'video_url' => __('admin.products.video_url'),
            'website_url' => __('admin.products.website_url'),
            'published_at' => __('admin.products.published_at'),
            'sales_model' => __('admin.products.sales_model'),
            'referral_url' => __('admin.products.referral_url'),
            'revenue_share_percent' => __('admin.products.revenue_share_percent'),
            'commercial_notes' => __('admin.products.commercial_notes'),
            ...$this->translatableAttributes('meta_title', __('admin.products.meta_title')),
            ...$this->translatableAttributes('meta_description', __('admin.products.meta_description')),
            'industryIds.*' => __('admin.products.industries'),
            'integrationIds.*' => __('admin.products.integrations'),
            'hardwareTypeIds.*' => __('admin.products.hardware_types'),
            ...$this->translatableAttributes('integrationNotes.*.note', __('admin.products.note')),
            ...$this->translatableAttributes('hardwareNotes.*.note', __('admin.products.note')),
            'features.*.value' => __('admin.products.feature_value'),
            ...$this->translatableAttributes('features.*.note', __('admin.products.note')),
            'editions' => __('admin.products.editions'),
            'editions.*.name' => __('admin.products.edition_name'),
            'editions.*.slug' => __('admin.common.field_slug'),
            ...$this->translatableAttributes('editions.*.description', __('admin.common.field_description')),
            ...$this->translatableAttributes('editions.*.includes', __('admin.products.edition_includes')),
            'editions.*.license_type' => __('admin.products.license_type'),
            'editions.*.price_display' => __('admin.products.price_display'),
            'editions.*.price' => __('admin.products.edition_price'),
            'editions.*.currency' => __('admin.products.currency'),
            'editions.*.price_period' => __('admin.products.price_period'),
            'editions.*.limits.users' => __('admin.products.limit_users'),
            'editions.*.limits.stores' => __('admin.products.limit_stores'),
            'editions.*.limits.terminals' => __('admin.products.limit_terminals'),
            'images' => __('admin.products.images'),
            'images.*.upload' => __('admin.products.image'),
            'newImages.*' => __('admin.products.image'),
            ...$this->translatableAttributes('images.*.alt', __('admin.products.image_alt')),
            'brochureUpload' => __('admin.products.brochure'),
        ];
    }

    /**
     * Product columns for the save action.
     */
    public function payload(): array
    {
        $priced = $this->price_display === ProductPriceDisplay::FromPrice->value;

        return [
            'vendor_id' => (int) $this->vendor_id,
            'category_id' => (int) $this->category_id,
            'name' => trim($this->name),
            'slug' => $this->slug,
            'tagline' => $this->tagline,
            'description' => $this->description,
            'deployment' => $this->orderedEnumValues(Deployment::class, $this->deployment),
            'platforms' => $this->orderedEnumValues(Platform::class, $this->platforms),
            'business_sizes' => $this->orderedEnumValues(BusinessSize::class, $this->business_sizes),
            'ui_languages' => $this->uiLanguagesPayload(),
            'price_display' => $this->price_display,
            'price_from' => $priced ? self::normalizeAmount($this->price_from) : null,
            'currency' => $this->currency,
            'price_period' => $priced ? $this->price_period : null,
            'status' => $this->status,
            'is_featured' => $this->is_featured,
            'video_url' => self::nullIfBlank($this->video_url),
            'website_url' => self::nullIfBlank($this->website_url),
            'sort_order' => (int) $this->sort_order,
            'sales_model' => $this->sales_model,
            'referral_url' => self::nullIfBlank($this->referral_url),
            'revenue_share_percent' => self::nullIfBlank($this->revenue_share_percent),
            'commercial_notes' => self::nullIfBlank($this->commercial_notes),
            'published_at' => trim($this->published_at) === '' ? null : Carbon::parse($this->published_at, config('app.timezone')),
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
        ];
    }

    /**
     * Everything the save action needs besides the product columns.
     *
     * @return array{
     *     product: array<string, mixed>,
     *     industries: list<int>,
     *     integrations: array<int, array<string, string>>,
     *     hardware_types: array<int, array<string, string>>,
     *     features: array<int, array{value: string, note: array<string, string>}>,
     *     editions: list<array<string, mixed>>,
     *     images: list<array{id: ?int, upload: ?TemporaryUploadedFile, alt: array<string, string>}>,
     *     brochure: ?TemporaryUploadedFile,
     *     remove_brochure: bool,
     * }
     */
    public function savePayload(): array
    {
        return [
            'product' => $this->payload(),
            'industries' => $this->ids($this->industryIds),
            'integrations' => $this->notedIds($this->integrationIds, $this->integrationNotes),
            'hardware_types' => $this->notedIds($this->hardwareTypeIds, $this->hardwareNotes),
            'features' => $this->featuresPayload(),
            'editions' => $this->editionsPayload(),
            'images' => array_map(fn (array $row): array => [
                'id' => isset($row['id']) && $row['id'] !== null && $row['id'] !== '' ? (int) $row['id'] : null,
                'upload' => $row['upload'] ?? null,
                'alt' => is_array($row['alt'] ?? null) ? $row['alt'] : [],
            ], array_values($this->images)),
            'brochure' => $this->brochureUpload,
            'remove_brochure' => $this->removeBrochure,
        ];
    }

    public function addEdition(): void
    {
        if (count($this->editions) >= self::EDITIONS_MAX) {
            $this->addError('editions', __('validation.max.array', ['attribute' => __('admin.products.editions'), 'max' => self::EDITIONS_MAX]));

            return;
        }

        $this->editions[] = [
            'key' => 'n'.Str::lower(Str::random(10)),
            'id' => null,
            'name' => '',
            'slug' => '',
            'description' => Translations::empty(),
            'includes' => Translations::empty(),
            'license_type' => LicenseType::Subscription->value,
            'price_display' => EditionPriceDisplay::OnRequest->value,
            'price' => '',
            'currency' => Currency::Uzs->value,
            'price_period' => '',
            'limits' => array_fill_keys(Edition::LIMIT_KEYS, ''),
            'is_recommended' => false,
        ];
    }

    public function removeEdition(int $index): void
    {
        $this->editions = $this->withoutIndex($this->editions, $index);
        $this->resetErrorBag('editions.*');
    }

    public function moveEdition(int $index, int $offset): void
    {
        $this->editions = $this->moved($this->editions, $index, $offset);
        $this->resetErrorBag('editions.*');
    }

    public function removeImage(int $index): void
    {
        $this->images = $this->withoutIndex($this->images, $index);
        $this->resetErrorBag('images.*');
    }

    public function moveImage(int $index, int $offset): void
    {
        $this->images = $this->moved($this->images, $index, $offset);
        $this->resetErrorBag('images.*');
    }

    /**
     * Validates the files just picked and adds them to the end of the image list.
     * Invalid files are dropped and never reach the list.
     *
     * @throws ValidationException
     */
    public function acceptNewImages(): void
    {
        $this->resetErrorBag(['newImages', 'newImages.*', 'images']);

        try {
            $this->validate([
                'newImages' => ['array'],
                'newImages.*' => self::imageRules(),
            ]);
        } catch (ValidationException $exception) {
            $this->newImages = [];

            throw $exception;
        }

        foreach ($this->newImages as $file) {
            if (count($this->images) >= self::IMAGES_MAX) {
                $this->addError('images', __('admin.products.errors.too_many_images', ['max' => self::IMAGES_MAX]));

                break;
            }

            $this->images[] = [
                'key' => 'n'.Str::lower(Str::random(10)),
                'id' => null,
                'upload' => $file,
                'alt' => Translations::empty(),
            ];
        }

        $this->newImages = [];
    }

    /**
     * @return list<mixed>
     */
    public static function imageRules(): array
    {
        return ['image', 'mimes:'.implode(',', self::IMAGE_MIMES), 'max:'.self::IMAGE_MAX_KB];
    }

    /**
     * Whether an upload can be shown as a preview (raster images only, never SVG).
     */
    public static function canPreview(mixed $upload): bool
    {
        return $upload instanceof TemporaryUploadedFile
            && in_array(strtolower($upload->getClientOriginalExtension()), self::IMAGE_MIMES, true)
            && $upload->isPreviewable();
    }

    /**
     * "1200000.00" -> "1200000", "99.50" -> "99.5".
     */
    public static function amountForForm(?string $amount): string
    {
        if ($amount === null || $amount === '') {
            return '';
        }

        return str_contains($amount, '.') ? rtrim(rtrim($amount, '0'), '.') : $amount;
    }

    protected function slugSourceFields(): array
    {
        return ['name'];
    }

    protected function slugSource(): string
    {
        return $this->name;
    }

    /**
     * @return list<mixed>
     */
    protected function priceRules(): array
    {
        return ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:'.self::PRICE_MAX];
    }

    /**
     * The keys of the feature matrix must be existing features.
     */
    protected function knownFeaturesRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_array($value) || $value === []) {
                return;
            }

            $known = Feature::query()->pluck('id')->map(fn (int $id): string => (string) $id)->all();
            $unknown = array_diff(array_map('strval', array_keys($value)), $known);

            if ($unknown !== []) {
                $fail(__('admin.products.errors.unknown_feature'));
            }
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function editionRow(Edition $edition): array
    {
        $includes = Translations::empty();

        foreach (Locale::values() as $locale) {
            $lines = $edition->getTranslation('includes', $locale, false);
            $includes[$locale] = is_array($lines) ? implode("\n", array_map('strval', $lines)) : (is_string($lines) ? $lines : '');
        }

        $limits = [];

        foreach (Edition::LIMIT_KEYS as $key) {
            $limit = $edition->limit($key);
            $limits[$key] = $limit === null ? '' : (string) $limit;
        }

        return [
            'key' => 'e'.$edition->getKey(),
            'id' => (int) $edition->getKey(),
            'name' => $edition->name,
            'slug' => $edition->slug,
            'description' => Translations::forForm($edition, 'description'),
            'includes' => $includes,
            'license_type' => $edition->license_type->value,
            'price_display' => $edition->price_display->value,
            'price' => self::amountForForm($edition->price),
            'currency' => $edition->currency->value,
            'price_period' => $edition->price_period?->value ?? '',
            'limits' => $limits,
            'is_recommended' => $edition->is_recommended,
        ];
    }

    /**
     * Editions with computed fields: sort order from the position; free editions and
     * "on request" editions carry no price or period.
     *
     * @return list<array<string, mixed>>
     */
    protected function editionsPayload(): array
    {
        $rows = [];

        foreach (array_values($this->editions) as $position => $row) {
            $free = $row['license_type'] === LicenseType::Free->value;
            $display = $free ? EditionPriceDisplay::OnRequest->value : $row['price_display'];
            $priced = $display !== EditionPriceDisplay::OnRequest->value;

            $limits = [];

            foreach (Edition::LIMIT_KEYS as $key) {
                $limit = $row['limits'][$key] ?? '';
                $limits[$key] = $limit === '' || $limit === null ? null : (int) $limit;
            }

            $includes = [];

            foreach (Locale::values() as $locale) {
                $text = (string) ($row['includes'][$locale] ?? '');
                $includes[$locale] = array_values(array_filter(
                    array_map('trim', preg_split('/\R/u', $text) ?: []),
                    fn (string $line): bool => $line !== '',
                ));
            }

            $rows[] = [
                'id' => isset($row['id']) && $row['id'] !== null && $row['id'] !== '' ? (int) $row['id'] : null,
                'name' => trim((string) $row['name']),
                'slug' => (string) $row['slug'],
                'description' => is_array($row['description'] ?? null) ? $row['description'] : [],
                'includes' => $includes,
                'license_type' => $row['license_type'],
                'price_display' => $display,
                'price' => $priced ? self::normalizeAmount((string) $row['price']) : null,
                'currency' => $row['currency'],
                'price_period' => $priced ? $row['price_period'] : null,
                'limits' => array_filter($limits, fn (?int $limit): bool => $limit !== null) === [] ? null : $limits,
                'is_recommended' => (bool) ($row['is_recommended'] ?? false),
                'sort_order' => $position,
            ];
        }

        return $rows;
    }

    /**
     * Only features with a value; the rest are unknown and get no row.
     *
     * @return array<int, array{value: string, note: array<string, string>}>
     */
    protected function featuresPayload(): array
    {
        $values = [];

        foreach ($this->features as $featureId => $row) {
            $value = (string) ($row['value'] ?? '');

            if ($value === '') {
                continue;
            }

            $values[(int) $featureId] = [
                'value' => $value,
                'note' => is_array($row['note'] ?? null) ? $row['note'] : [],
            ];
        }

        return $values;
    }

    /**
     * @param  list<string>  $selected
     * @param  array<int, array{note: array<string, string>}>  $notes
     * @return array<int, array<string, string>>
     */
    protected function notedIds(array $selected, array $notes): array
    {
        $result = [];

        foreach ($this->ids($selected) as $id) {
            $note = $notes[$id]['note'] ?? null;
            $result[$id] = is_array($note) ? $note : [];
        }

        return $result;
    }

    /**
     * @param  list<string>  $values
     * @return list<int>
     */
    protected function ids(array $values): array
    {
        return array_values(array_unique(array_map('intval', $values)));
    }

    /**
     * @return array<int, array{value: string, note: array<string, string>}>
     */
    protected function emptyFeatureValues(): array
    {
        $values = [];

        foreach (Feature::query()->pluck('id') as $id) {
            $values[(int) $id] = ['value' => '', 'note' => Translations::empty()];
        }

        return $values;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, array{note: array<string, string>}>
     */
    protected function emptyNotes(array $ids): array
    {
        $notes = [];

        foreach ($ids as $id) {
            $notes[(int) $id] = ['note' => Translations::empty()];
        }

        return $notes;
    }

    /**
     * @param  iterable<BackedEnum>|null  $enums
     * @return list<string>
     */
    protected function enumValues(?iterable $enums): array
    {
        $values = [];

        foreach ($enums ?? [] as $enum) {
            $values[] = (string) $enum->value;
        }

        return $values;
    }

    /**
     * Selected values in the enum's own order; null when nothing is selected.
     *
     * @param  class-string<BackedEnum>  $enum
     * @param  list<string>  $selected
     * @return list<string>|null
     */
    protected function orderedEnumValues(string $enum, array $selected): ?array
    {
        $values = array_values(array_filter(
            array_map(fn (BackedEnum $case): string => (string) $case->value, $enum::cases()),
            fn (string $value): bool => in_array($value, $selected, true),
        ));

        return $values === [] ? null : $values;
    }

    /**
     * @return list<string>|null
     */
    protected function uiLanguagesPayload(): ?array
    {
        $others = preg_split('/\s*,\s*/', strtolower(trim($this->ui_languages_other)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $known = array_values(array_intersect(Locale::values(), $this->ui_languages));
        $languages = array_values(array_unique([...$known, ...$others]));

        return $languages === [] ? null : $languages;
    }

    /**
     * @param  list<mixed>  $rows
     * @return list<mixed>
     */
    protected function withoutIndex(array $rows, int $index): array
    {
        $rows = array_values($rows);
        unset($rows[$index]);

        return array_values($rows);
    }

    /**
     * @param  list<mixed>  $rows
     * @return list<mixed>
     */
    protected function moved(array $rows, int $index, int $offset): array
    {
        $rows = array_values($rows);
        $target = $index + ($offset < 0 ? -1 : 1);

        if (! isset($rows[$index], $rows[$target])) {
            return $rows;
        }

        [$rows[$index], $rows[$target]] = [$rows[$target], $rows[$index]];

        return $rows;
    }

    protected static function normalizeAmount(string $amount): string
    {
        return trim($amount);
    }

    protected static function nullIfBlank(string $value): ?string
    {
        return trim($value) === '' ? null : trim($value);
    }
}
