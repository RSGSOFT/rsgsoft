<?php

namespace App\Livewire\Admin\Forms;

use App\Livewire\Admin\Forms\Concerns\HasSlug;
use App\Models\Industry;
use App\Support\Translations;

class IndustryForm extends CatalogForm
{
    use HasSlug;

    /**
     * @var array<string, string>
     */
    public array $name = [];

    public string $icon = '';

    public string $sort_order = '0';

    public function fillFrom(?Industry $industry): void
    {
        if ($industry === null) {
            $this->name = Translations::empty();

            return;
        }

        $this->name = Translations::forForm($industry, 'name');
        $this->slug = $industry->slug;
        $this->suggestSlug = false;
        $this->icon = (string) $industry->icon;
        $this->sort_order = (string) $industry->sort_order;
    }

    public function rules(): array
    {
        return [
            ...$this->translatableRules('name', true, self::NAME_MAX),
            'slug' => $this->slugRules('industries', $this->recordId),
            'icon' => ['nullable', 'string', 'max:100'],
            'sort_order' => $this->sortOrderRules(),
        ];
    }

    public function validationAttributes(): array
    {
        return [
            ...parent::validationAttributes(),
            ...$this->translatableAttributes('name', __('admin.common.field_name')),
            'icon' => __('admin.common.field_icon'),
        ];
    }

    public function payload(): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'icon' => trim($this->icon) === '' ? null : trim($this->icon),
            'sort_order' => (int) $this->sort_order,
        ];
    }

    protected function slugSourceFields(): array
    {
        return ['name.uz', 'name.en'];
    }

    protected function slugSource(): string
    {
        return trim($this->name['uz'] ?? '') !== '' ? $this->name['uz'] : (string) ($this->name['en'] ?? '');
    }
}
