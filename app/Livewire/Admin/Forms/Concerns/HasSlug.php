<?php

namespace App\Livewire\Admin\Forms\Concerns;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Slug field: suggested from the name while creating, never changed automatically on edit.
 */
trait HasSlug
{
    public string $slug = '';

    /**
     * True while creating and until the admin types a slug of their own.
     */
    public bool $suggestSlug = true;

    /**
     * Form fields (relative to the form) that the slug is suggested from.
     *
     * @return list<string>
     */
    abstract protected function slugSourceFields(): array;

    abstract protected function slugSource(): string;

    public function syncSlug(string $field): void
    {
        if ($field === 'slug') {
            $this->slug = trim($this->slug);

            if ($this->slug !== '') {
                $this->suggestSlug = false;
            }

            return;
        }

        if ($this->suggestSlug && in_array($field, $this->slugSourceFields(), true)) {
            $this->slug = Str::slug($this->slugSource());
        }
    }

    /**
     * Lowercase latin letters and digits, separated by single hyphens.
     */
    public static function slugPattern(): string
    {
        return '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';
    }

    /**
     * @return list<mixed>
     */
    protected function slugRules(string $table, ?int $ignoreId): array
    {
        return [
            'required',
            'string',
            'max:255',
            'regex:'.self::slugPattern(),
            Rule::unique($table, 'slug')->ignore($ignoreId),
        ];
    }
}
