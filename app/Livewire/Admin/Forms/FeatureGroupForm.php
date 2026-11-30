<?php

namespace App\Livewire\Admin\Forms;

use App\Models\FeatureGroup;
use App\Support\Translations;

class FeatureGroupForm extends CatalogForm
{
    /**
     * @var array<string, string>
     */
    public array $name = [];

    public string $sort_order = '0';

    public function fillFrom(?FeatureGroup $group): void
    {
        if ($group === null) {
            $this->name = Translations::empty();

            return;
        }

        $this->name = Translations::forForm($group, 'name');
        $this->sort_order = (string) $group->sort_order;
    }

    public function rules(): array
    {
        return [
            ...$this->translatableRules('name', true, self::NAME_MAX),
            'sort_order' => $this->sortOrderRules(),
        ];
    }

    public function validationAttributes(): array
    {
        return [
            ...parent::validationAttributes(),
            ...$this->translatableAttributes('name', __('admin.common.field_name')),
        ];
    }

    public function payload(): array
    {
        return [
            'name' => $this->name,
            'sort_order' => (int) $this->sort_order,
        ];
    }
}
