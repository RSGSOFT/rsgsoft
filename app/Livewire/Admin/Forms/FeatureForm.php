<?php

namespace App\Livewire\Admin\Forms;

use App\Livewire\Admin\Forms\Concerns\HasSlug;
use App\Models\Feature;
use App\Support\Translations;

class FeatureForm extends CatalogForm
{
    use HasSlug;

    /**
     * @var array<string, string>
     */
    public array $name = [];

    /**
     * @var array<string, string>
     */
    public array $description = [];

    public string $sort_order = '0';

    public function fillFrom(?Feature $feature): void
    {
        $this->resetErrorBag();

        if ($feature === null) {
            $this->reset();
            $this->name = Translations::empty();
            $this->description = Translations::empty();

            return;
        }

        $this->name = Translations::forForm($feature, 'name');
        $this->description = Translations::forForm($feature, 'description');
        $this->slug = $feature->slug;
        $this->suggestSlug = false;
        $this->sort_order = (string) $feature->sort_order;
    }

    public function rules(): array
    {
        return [
            ...$this->translatableRules('name', true, self::NAME_MAX),
            ...$this->translatableRules('description', false, self::TEXT_MAX),
            'slug' => $this->slugRules('features', $this->recordId),
            'sort_order' => $this->sortOrderRules(),
        ];
    }

    public function validationAttributes(): array
    {
        return [
            ...parent::validationAttributes(),
            ...$this->translatableAttributes('name', __('admin.common.field_name')),
            ...$this->translatableAttributes('description', __('admin.common.field_description')),
        ];
    }

    public function payload(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'slug' => $this->slug,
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
