<?php

namespace App\Livewire\Admin\Forms;

use App\Livewire\Admin\Forms\Concerns\HasSlug;
use App\Models\Category;
use App\Support\Translations;
use Closure;
use Illuminate\Validation\Rule;

class CategoryForm extends CatalogForm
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

    /**
     * Category id as a string from the select; '' = top level.
     */
    public string $parent_id = '';

    public string $icon = '';

    public bool $is_active = true;

    public string $sort_order = '0';

    public function fillFrom(?Category $category): void
    {
        if ($category === null) {
            $this->name = Translations::empty();
            $this->description = Translations::empty();

            return;
        }

        $this->name = Translations::forForm($category, 'name');
        $this->description = Translations::forForm($category, 'description');
        $this->slug = $category->slug;
        $this->suggestSlug = false;
        $this->parent_id = $category->parent_id === null ? '' : (string) $category->parent_id;
        $this->icon = (string) $category->icon;
        $this->is_active = $category->is_active;
        $this->sort_order = (string) $category->sort_order;
    }

    /**
     * One level of nesting: the parent must be a top-level category, not the category itself,
     * and a category with sub-categories must stay top-level.
     */
    public function rules(): array
    {
        return [
            ...$this->translatableRules('name', true, self::NAME_MAX),
            ...$this->translatableRules('description', false, self::TEXT_MAX),
            'slug' => $this->slugRules('categories', $this->recordId),
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->whereNull('parent_id'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($this->recordId === null || $value === null || $value === '') {
                        return;
                    }

                    if ((int) $value === $this->recordId) {
                        $fail(__('admin.categories.errors.parent_self'));

                        return;
                    }

                    if (Category::query()->where('parent_id', $this->recordId)->exists()) {
                        $fail(__('admin.categories.errors.parent_has_children'));
                    }
                },
            ],
            'icon' => ['nullable', 'string', 'max:100'],
            'is_active' => ['boolean'],
            'sort_order' => $this->sortOrderRules(),
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'parent_id.exists' => __('admin.categories.errors.parent_not_top_level'),
        ];
    }

    public function validationAttributes(): array
    {
        return [
            ...parent::validationAttributes(),
            ...$this->translatableAttributes('name', __('admin.common.field_name')),
            ...$this->translatableAttributes('description', __('admin.common.field_description')),
            'parent_id' => __('admin.categories.parent'),
            'icon' => __('admin.common.field_icon'),
        ];
    }

    public function payload(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'slug' => $this->slug,
            'parent_id' => $this->parent_id === '' ? null : (int) $this->parent_id,
            'icon' => trim($this->icon) === '' ? null : trim($this->icon),
            'is_active' => $this->is_active,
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
