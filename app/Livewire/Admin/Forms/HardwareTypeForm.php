<?php

namespace App\Livewire\Admin\Forms;

use App\Livewire\Admin\Forms\Concerns\HasSlug;
use App\Models\HardwareType;
use App\Support\Translations;

class HardwareTypeForm extends CatalogForm
{
    use HasSlug;

    /**
     * @var array<string, string>
     */
    public array $name = [];

    public function fillFrom(?HardwareType $hardwareType): void
    {
        if ($hardwareType === null) {
            $this->name = Translations::empty();

            return;
        }

        $this->name = Translations::forForm($hardwareType, 'name');
        $this->slug = $hardwareType->slug;
        $this->suggestSlug = false;
    }

    public function rules(): array
    {
        return [
            ...$this->translatableRules('name', true, self::NAME_MAX),
            'slug' => $this->slugRules('hardware_types', $this->recordId),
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
            'slug' => $this->slug,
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
