<?php

namespace App\Livewire\Admin\Forms;

use App\Enums\IntegrationType;
use App\Livewire\Admin\Forms\Concerns\HasSlug;
use App\Models\Integration;
use Illuminate\Validation\Rule;

class IntegrationForm extends CatalogForm
{
    use HasSlug;

    public string $name = '';

    public string $type = '';

    public function fillFrom(?Integration $integration): void
    {
        if ($integration === null) {
            return;
        }

        $this->name = $integration->name;
        $this->slug = $integration->slug;
        $this->suggestSlug = false;
        $this->type = $integration->type->value;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.self::NAME_MAX],
            'slug' => $this->slugRules('integrations', $this->recordId),
            'type' => ['required', Rule::enum(IntegrationType::class)],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            ...parent::validationAttributes(),
            'name' => __('admin.common.field_name'),
            'type' => __('admin.integrations.type'),
        ];
    }

    public function payload(): array
    {
        return [
            'name' => trim($this->name),
            'slug' => $this->slug,
            'type' => $this->type,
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
