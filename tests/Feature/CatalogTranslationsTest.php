<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Edition;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTranslationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_translatable_attributes_are_declared(): void
    {
        $this->assertSame(['description'], (new Vendor)->getTranslatableAttributes());
        $this->assertSame(['name', 'description'], (new Category)->getTranslatableAttributes());
        $this->assertSame(['tagline', 'description', 'meta_title', 'meta_description'], (new Product)->getTranslatableAttributes());
        $this->assertSame(['alt'], (new ProductImage)->getTranslatableAttributes());
        $this->assertSame(['description', 'includes'], (new Edition)->getTranslatableAttributes());
        $this->assertSame(['name'], (new Industry)->getTranslatableAttributes());
        $this->assertSame(['name'], (new HardwareType)->getTranslatableAttributes());
        $this->assertSame(['name'], (new FeatureGroup)->getTranslatableAttributes());
        $this->assertSame(['name', 'description'], (new Feature)->getTranslatableAttributes());
    }

    public function test_product_and_vendor_names_are_not_translated(): void
    {
        $this->assertNotContains('name', (new Product)->getTranslatableAttributes());
        $this->assertNotContains('name', (new Vendor)->getTranslatableAttributes());
    }

    public function test_category_name_follows_app_locale_and_falls_back_to_uz(): void
    {
        $category = Category::factory()->create([
            'name' => ['uz' => 'Ombor', 'ru' => 'Склад'],
        ])->fresh();

        app()->setLocale('ru');
        $this->assertSame('Склад', $category->name);

        app()->setLocale('en');
        $this->assertSame('Ombor', $category->name);
        $this->assertSame('', $category->getTranslation('name', 'en', false));
    }

    public function test_product_tagline_and_meta_are_stored_per_locale(): void
    {
        $product = Product::factory()->create([
            'tagline' => ['uz' => 'Qisqa', 'ru' => 'Коротко', 'en' => 'Short'],
            'meta_title' => ['en' => 'Meta'],
        ])->fresh();

        $this->assertSame(['uz' => 'Qisqa', 'ru' => 'Коротко', 'en' => 'Short'], $product->getTranslations('tagline'));
        $this->assertSame('Meta', $product->getTranslation('meta_title', 'en'));
    }

    public function test_edition_includes_hold_a_list_per_locale(): void
    {
        $edition = Edition::factory()->create([
            'includes' => ['en' => ['1 store', 'Email support'], 'ru' => ['1 магазин']],
        ])->fresh();

        $this->assertSame(['1 store', 'Email support'], $edition->getTranslation('includes', 'en'));
        $this->assertSame(['1 магазин'], $edition->getTranslation('includes', 'ru'));
    }

    public function test_setting_a_plain_value_writes_the_current_locale(): void
    {
        app()->setLocale('ru');

        $industry = Industry::factory()->create(['name' => ['uz' => 'Savdo']]);
        $industry->name = 'Торговля';
        $industry->save();

        $this->assertSame(['uz' => 'Savdo', 'ru' => 'Торговля'], $industry->fresh()->getTranslations('name'));
    }
}
