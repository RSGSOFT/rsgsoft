<?php

namespace App\Livewire\Admin\Forms;

use App\Enums\Locale;
use Livewire\Form;

/**
 * Base for admin catalog forms: validation rules and labels for uz/ru/en fields.
 *
 * The record id is set by the component right before validation (never bound from the browser).
 */
abstract class CatalogForm extends Form
{
    public const NAME_MAX = 255;

    public const TEXT_MAX = 20000;

    public const SORT_ORDER_MAX = 1000000;

    protected ?int $recordId = null;

    /**
     * @return array<string, mixed>
     */
    abstract public function rules(): array;

    /**
     * @return array<string, mixed> attributes for the save action
     */
    abstract public function payload(): array;

    /**
     * @return array<string, mixed>
     */
    public function validateFor(?int $recordId): array
    {
        $this->recordId = $recordId;

        return $this->validate();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => __('admin.common.slug_format'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validationAttributes(): array
    {
        return [
            'slug' => __('admin.common.field_slug'),
            'sort_order' => __('admin.common.field_sort_order'),
        ];
    }

    /**
     * uz is required when the field is required; ru and en are always optional.
     *
     * @return array<string, list<string>>
     */
    protected function translatableRules(string $key, bool $required, int $max): array
    {
        $rules = [$key => ['array']];

        foreach (Locale::values() as $locale) {
            $rules[$key.'.'.$locale] = [
                $required && $locale === Locale::Uz->value ? 'required' : 'nullable',
                'string',
                'max:'.$max,
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function translatableAttributes(string $key, string $label): array
    {
        $attributes = [];

        foreach (Locale::values() as $locale) {
            $attributes[$key.'.'.$locale] = $label.' ('.strtoupper($locale).')';
        }

        return $attributes;
    }

    /**
     * @return list<string>
     */
    protected function sortOrderRules(): array
    {
        return ['required', 'integer', 'min:0', 'max:'.self::SORT_ORDER_MAX];
    }
}
