<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Support\Translations;
use Tests\TestCase;

/**
 * Uses the app container: spatie/laravel-translatable dispatches an event for every translation set.
 */
class TranslationsTest extends TestCase
{
    public function test_apply_trims_values_and_drops_blank_locales(): void
    {
        $category = new Category;

        Translations::apply($category, 'name', ['uz' => '  Kassa ', 'ru' => '', 'en' => '   ', 'de' => 'Kasse']);

        $this->assertSame(['uz' => 'Kassa'], $category->getTranslations('name'));
    }

    public function test_apply_replaces_existing_translations(): void
    {
        $category = new Category;
        $category->setTranslations('name', ['uz' => 'A', 'ru' => 'Б', 'en' => 'C']);

        Translations::apply($category, 'name', ['uz' => 'A2', 'ru' => '', 'en' => 'C']);

        $this->assertSame(['uz' => 'A2', 'en' => 'C'], $category->getTranslations('name'));
    }

    public function test_all_blank_field_becomes_null(): void
    {
        $category = new Category;
        $category->setTranslations('description', ['uz' => 'Matn']);

        Translations::apply($category, 'description', ['uz' => '', 'ru' => '', 'en' => '']);

        $this->assertNull($category->getAttributes()['description']);
    }

    public function test_missing_locales_lists_empty_languages_in_order(): void
    {
        $category = new Category;
        $category->setTranslations('name', ['ru' => 'Касса']);

        $this->assertSame(['uz', 'en'], Translations::missingLocales($category, 'name'));
        $this->assertSame(['uz' => '', 'ru' => 'Касса', 'en' => ''], Translations::forForm($category, 'name'));
    }
}
