<?php

namespace App\Livewire\Admin\Concerns;

use App\Livewire\Admin\Forms\Concerns\HasSlug;

/**
 * Passes property updates to slug-aware form objects ("form.name.uz" -> $this->form->syncSlug('name.uz')).
 */
trait SuggestsSlugs
{
    public function updatedSuggestsSlugs(string $property): void
    {
        if (! str_contains($property, '.')) {
            return;
        }

        [$formProperty, $field] = explode('.', $property, 2);

        if (! property_exists($this, $formProperty)) {
            return;
        }

        $form = $this->{$formProperty};

        if (is_object($form) && in_array(HasSlug::class, class_uses_recursive($form), true)) {
            $form->syncSlug($field);
        }
    }
}
