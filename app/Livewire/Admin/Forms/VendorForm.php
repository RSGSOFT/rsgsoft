<?php

namespace App\Livewire\Admin\Forms;

use App\Enums\Market;
use App\Enums\PartnerLevel;
use App\Livewire\Admin\Forms\Concerns\HasSlug;
use App\Models\Vendor;
use App\Support\Translations;
use Illuminate\Validation\Rule;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class VendorForm extends CatalogForm
{
    use HasSlug;

    public const LOGO_MAX_KB = 2048;

    public string $name = '';

    public string $country = '';

    public string $market = '';

    public string $partner_level = '';

    public string $website_url = '';

    /**
     * @var array<string, string>
     */
    public array $description = [];

    public bool $is_active = true;

    public string $sort_order = '0';

    public ?TemporaryUploadedFile $logoUpload = null;

    public bool $removeLogo = false;

    public function fillFrom(?Vendor $vendor): void
    {
        if ($vendor === null) {
            $this->description = Translations::empty();

            return;
        }

        $this->name = $vendor->name;
        $this->slug = $vendor->slug;
        $this->suggestSlug = false;
        $this->country = (string) $vendor->country;
        $this->market = $vendor->market->value;
        $this->partner_level = $vendor->partner_level->value;
        $this->website_url = (string) $vendor->website_url;
        $this->description = Translations::forForm($vendor, 'description');
        $this->is_active = $vendor->is_active;
        $this->sort_order = (string) $vendor->sort_order;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.self::NAME_MAX],
            'slug' => $this->slugRules('vendors', $this->recordId),
            'country' => ['required', 'string', 'size:2', 'regex:/^[A-Za-z]{2}$/'],
            'market' => ['required', Rule::enum(Market::class)],
            'partner_level' => ['required', Rule::enum(PartnerLevel::class)],
            'website_url' => ['nullable', 'string', 'max:255', 'url:http,https'],
            ...$this->translatableRules('description', false, self::TEXT_MAX),
            'is_active' => ['boolean'],
            'sort_order' => $this->sortOrderRules(),
            'logoUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::LOGO_MAX_KB],
            'removeLogo' => ['boolean'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            ...parent::validationAttributes(),
            'name' => __('admin.common.field_name'),
            'country' => __('admin.vendors.country'),
            'market' => __('admin.vendors.market'),
            'partner_level' => __('admin.vendors.partner_level'),
            'website_url' => __('admin.vendors.website_url'),
            'logoUpload' => __('admin.vendors.logo'),
            ...$this->translatableAttributes('description', __('admin.common.field_description')),
        ];
    }

    public function payload(): array
    {
        return [
            'name' => trim($this->name),
            'slug' => $this->slug,
            'country' => strtoupper(trim($this->country)),
            'market' => $this->market,
            'partner_level' => $this->partner_level,
            'website_url' => trim($this->website_url) === '' ? null : trim($this->website_url),
            'description' => $this->description,
            'is_active' => $this->is_active,
            'sort_order' => (int) $this->sort_order,
        ];
    }

    protected function slugSourceFields(): array
    {
        return ['name'];
    }

    protected function slugSource(): string
    {
        return $this->name;
    }
}
