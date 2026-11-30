<?php

namespace Tests\Feature;

use App\Livewire\Admin\Categories\CategoryEdit;
use App\Livewire\Admin\Categories\CategoryIndex;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCategoriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_list_renders_with_parent_and_missing_languages(): void
    {
        $parent = Category::factory()->create(['name' => ['uz' => 'Savdo', 'ru' => 'Торговля', 'en' => 'Trade']]);
        Category::factory()->childOf($parent)->create(['name' => ['uz' => 'Kassa', 'en' => 'Cash desk']]);

        $this->get(route('admin.categories.index'), ['Accept-Language' => 'uz'])
            ->assertOk()
            ->assertSee('Kassa')
            ->assertSee('Savdo')
            ->assertSee('data-missing-locales="ru"', false);
    }

    public function test_search_matches_any_locale(): void
    {
        Category::factory()->create(['name' => ['uz' => 'Ombor', 'ru' => 'Склад', 'en' => 'Warehouse']]);
        Category::factory()->create(['name' => ['uz' => 'Dorixona', 'ru' => 'Аптека', 'en' => 'Pharmacy']]);

        Livewire::test(CategoryIndex::class)
            ->set('search', 'Склад')
            ->assertSee('Ombor')
            ->assertDontSee('Dorixona')
            ->set('search', 'pharm')
            ->assertSee('Dorixona')
            ->assertDontSee('Ombor');
    }

    public function test_filters_by_status_and_level(): void
    {
        $parent = Category::factory()->create(['slug' => 'top-one']);
        Category::factory()->childOf($parent)->inactive()->create(['slug' => 'child-hidden']);

        Livewire::test(CategoryIndex::class)
            ->set('active', '0')
            ->assertSee('data-row="child-hidden"', false)
            ->assertDontSee('data-row="top-one"', false)
            ->set('active', '')
            ->set('level', 'top')
            ->assertSee('data-row="top-one"', false)
            ->assertDontSee('data-row="child-hidden"', false)
            ->set('level', 'sub')
            ->assertSee('data-row="child-hidden"', false)
            ->assertDontSee('data-row="top-one"', false);
    }

    public function test_admin_can_create_a_category_with_slug_from_the_uz_name(): void
    {
        $parent = Category::factory()->create();

        Livewire::test(CategoryEdit::class)
            ->set('form.name.uz', "Do'kon tizimlari")
            ->assertSet('form.slug', 'dokon-tizimlari')
            ->set('form.name.en', 'Store systems')
            ->assertSet('form.slug', 'dokon-tizimlari')
            ->set('form.parent_id', (string) $parent->id)
            ->set('form.description.ru', 'Описание')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->where('slug', 'dokon-tizimlari')->sole();

        $this->assertSame(['uz' => "Do'kon tizimlari", 'en' => 'Store systems'], $category->getTranslations('name'));
        $this->assertSame(['ru' => 'Описание'], $category->getTranslations('description'));
        $this->assertSame($parent->id, $category->parent_id);
    }

    public function test_slug_falls_back_to_the_en_name(): void
    {
        Livewire::test(CategoryEdit::class)
            ->set('form.name.en', 'Point of sale')
            ->assertSet('form.slug', 'point-of-sale');
    }

    public function test_uz_name_is_required_and_other_languages_are_optional(): void
    {
        Livewire::test(CategoryEdit::class)
            ->set('form.name.ru', 'Только русский')
            ->set('form.slug', 'only-ru')
            ->call('save')
            ->assertHasErrors(['form.name.uz' => 'required'])
            ->assertHasNoErrors(['form.name.ru', 'form.name.en'])
            ->assertSee('data-tab-error', false);

        $this->assertSame(0, Category::query()->count());
    }

    public function test_slug_must_be_unique(): void
    {
        Category::factory()->create(['slug' => 'pos']);

        Livewire::test(CategoryEdit::class)
            ->set('form.name.uz', 'POS')
            ->set('form.slug', 'pos')
            ->call('save')
            ->assertHasErrors(['form.slug' => 'unique']);
    }

    public function test_edit_keeps_the_slug_when_the_name_changes(): void
    {
        $category = Category::factory()->create(['slug' => 'erp', 'name' => ['uz' => 'ERP']]);

        Livewire::test(CategoryEdit::class, ['category' => $category])
            ->set('form.name.uz', 'Korxona boshqaruvi')
            ->assertSet('form.slug', 'erp')
            ->call('save')
            ->assertHasNoErrors();

        $category->refresh();
        $this->assertSame('erp', $category->slug);
        $this->assertSame('Korxona boshqaruvi', $category->getTranslation('name', 'uz'));
    }

    public function test_parent_must_be_a_top_level_category(): void
    {
        $top = Category::factory()->create();
        $child = Category::factory()->childOf($top)->create();

        Livewire::test(CategoryEdit::class)
            ->set('form.name.uz', 'Nabira')
            ->set('form.parent_id', (string) $child->id)
            ->call('save')
            ->assertHasErrors(['form.parent_id'])
            ->assertSee(__('admin.categories.errors.parent_not_top_level'));
    }

    public function test_category_cannot_be_its_own_parent(): void
    {
        $category = Category::factory()->create();

        Livewire::test(CategoryEdit::class, ['category' => $category])
            ->set('form.parent_id', (string) $category->id)
            ->call('save')
            ->assertHasErrors(['form.parent_id'])
            ->assertSee(__('admin.categories.errors.parent_self'));

        $this->assertNull($category->refresh()->parent_id);
    }

    public function test_category_with_children_cannot_get_a_parent(): void
    {
        $category = Category::factory()->create();
        Category::factory()->childOf($category)->create();
        $otherTop = Category::factory()->create();

        Livewire::test(CategoryEdit::class, ['category' => $category])
            ->assertSee(__('admin.categories.has_children_hint'))
            ->set('form.parent_id', (string) $otherTop->id)
            ->call('save')
            ->assertHasErrors(['form.parent_id'])
            ->assertSee(__('admin.categories.errors.parent_has_children'));

        $this->assertNull($category->refresh()->parent_id);
    }

    public function test_parent_options_are_top_level_categories_except_itself(): void
    {
        $category = Category::factory()->create();
        $otherTop = Category::factory()->create();
        $child = Category::factory()->childOf($otherTop)->create();

        Livewire::test(CategoryEdit::class, ['category' => $category])
            ->assertViewHas('parentOptions', fn ($options) => $options->pluck('id')->all() === [$otherTop->id]);

        $this->assertNotNull($child);
    }

    public function test_delete_removes_an_unused_category(): void
    {
        $category = Category::factory()->create();

        Livewire::test(CategoryIndex::class)
            ->call('confirmDelete', $category->id)
            ->call('deleteConfirmed')
            ->assertSet('flashType', 'success');

        $this->assertModelMissing($category);
    }

    public function test_delete_is_blocked_by_sub_categories(): void
    {
        $category = Category::factory()->create();
        Category::factory()->childOf($category)->create();

        Livewire::test(CategoryIndex::class)
            ->call('confirmDelete', $category->id)
            ->call('deleteConfirmed')
            ->assertSee(__('admin.categories.delete_blocked_children', ['count' => 1]));

        $this->assertModelExists($category);
    }

    public function test_delete_is_blocked_by_products(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create();

        Livewire::test(CategoryIndex::class)
            ->call('confirmDelete', $category->id)
            ->call('deleteConfirmed')
            ->assertSee(__('admin.categories.delete_blocked_products', ['count' => 1]));

        $this->assertModelExists($category);
    }
}
