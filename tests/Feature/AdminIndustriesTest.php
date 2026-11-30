<?php

namespace Tests\Feature;

use App\Livewire\Admin\Industries\IndustryEdit;
use App\Livewire\Admin\Industries\IndustryIndex;
use App\Models\Industry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminIndustriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_list_renders_in_sort_order_with_missing_languages(): void
    {
        Industry::factory()->create(['name' => ['uz' => 'Chakana savdo'], 'sort_order' => 2]);
        Industry::factory()->create(['name' => ['uz' => 'Dorixona', 'ru' => 'Аптека', 'en' => 'Pharmacy'], 'sort_order' => 1]);

        $this->get(route('admin.industries.index'), ['Accept-Language' => 'uz'])
            ->assertOk()
            ->assertSeeInOrder(['Dorixona', 'Chakana savdo'])
            ->assertSee('data-missing-locales="ru,en"', false);
    }

    public function test_search_matches_any_locale_and_slug(): void
    {
        Industry::factory()->create(['slug' => 'retail', 'name' => ['uz' => 'Chakana', 'ru' => 'Розница', 'en' => 'Retail']]);
        Industry::factory()->create(['slug' => 'horeca', 'name' => ['uz' => 'HoReCa', 'ru' => 'Общепит', 'en' => 'HoReCa']]);

        Livewire::test(IndustryIndex::class)
            ->set('search', 'Розница')
            ->assertSee('data-row="retail"', false)
            ->assertDontSee('data-row="horeca"', false)
            ->set('search', 'horeca')
            ->assertSee('data-row="horeca"', false)
            ->assertDontSee('data-row="retail"', false);
    }

    public function test_admin_can_create_an_industry(): void
    {
        Livewire::test(IndustryEdit::class)
            ->set('form.name.uz', 'Ishlab chiqarish')
            ->assertSet('form.slug', 'ishlab-chiqarish')
            ->set('form.name.ru', 'Производство')
            ->set('form.icon', 'factory')
            ->set('form.sort_order', '3')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.industries.index'));

        $industry = Industry::query()->sole();
        $this->assertSame('ishlab-chiqarish', $industry->slug);
        $this->assertSame(['uz' => 'Ishlab chiqarish', 'ru' => 'Производство'], $industry->getTranslations('name'));
        $this->assertSame('factory', $industry->icon);
        $this->assertSame(3, $industry->sort_order);
    }

    public function test_validation_requires_uz_name_and_unique_slug(): void
    {
        Industry::factory()->create(['slug' => 'retail']);

        Livewire::test(IndustryEdit::class)
            ->set('form.name.en', 'Retail')
            ->set('form.slug', 'retail')
            ->set('form.sort_order', '-1')
            ->call('save')
            ->assertHasErrors(['form.name.uz' => 'required', 'form.slug' => 'unique', 'form.sort_order' => 'min']);

        $this->assertSame(1, Industry::query()->count());
    }

    public function test_edit_keeps_the_slug(): void
    {
        $industry = Industry::factory()->create(['slug' => 'retail', 'name' => ['uz' => 'Chakana']]);

        Livewire::test(IndustryEdit::class, ['industry' => $industry])
            ->set('form.name.uz', 'Chakana savdo')
            ->assertSet('form.slug', 'retail')
            ->call('save')
            ->assertHasNoErrors();

        $industry->refresh();
        $this->assertSame('retail', $industry->slug);
        $this->assertSame('Chakana savdo', $industry->getTranslation('name', 'uz'));
    }

    public function test_delete_removes_an_unused_industry(): void
    {
        $industry = Industry::factory()->create();

        Livewire::test(IndustryIndex::class)
            ->call('confirmDelete', $industry->id)
            ->call('deleteConfirmed')
            ->assertSee(__('admin.common.deleted'));

        $this->assertModelMissing($industry);
    }

    public function test_delete_is_blocked_while_linked_to_products(): void
    {
        $industry = Industry::factory()->create();
        Product::factory()->create()->industries()->attach($industry);

        Livewire::test(IndustryIndex::class)
            ->call('confirmDelete', $industry->id)
            ->call('deleteConfirmed')
            ->assertSee(__('admin.industries.delete_blocked', ['count' => 1]));

        $this->assertModelExists($industry);
        $this->assertDatabaseCount('industry_product', 1);
    }
}
