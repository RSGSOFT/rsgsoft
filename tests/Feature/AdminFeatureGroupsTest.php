<?php

namespace Tests\Feature;

use App\Enums\FeatureValue;
use App\Livewire\Admin\FeatureGroups\FeatureGroupEdit;
use App\Livewire\Admin\FeatureGroups\FeatureGroupIndex;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminFeatureGroupsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_list_renders_groups_with_feature_counts_and_missing_languages(): void
    {
        $group = FeatureGroup::factory()->create(['name' => ['uz' => 'Savdo']]);
        Feature::factory()->count(2)->for($group, 'group')->create();

        $this->get(route('admin.feature-groups.index'), ['Accept-Language' => 'uz'])
            ->assertOk()
            ->assertSee('Savdo')
            ->assertSee('data-missing-locales="ru,en"', false);

        Livewire::test(FeatureGroupIndex::class)
            ->assertViewHas('featureGroups', fn ($groups) => $groups->first()->features_count === 2);
    }

    public function test_search_matches_any_locale(): void
    {
        FeatureGroup::factory()->create(['name' => ['uz' => 'Ombor', 'ru' => 'Склад', 'en' => 'Warehouse']]);
        FeatureGroup::factory()->create(['name' => ['uz' => 'Hisobot', 'ru' => 'Отчёты', 'en' => 'Reports']]);

        Livewire::test(FeatureGroupIndex::class)
            ->set('search', 'wareh')
            ->assertSee('Ombor')
            ->assertDontSee('Hisobot');
    }

    public function test_admin_can_create_a_group_and_is_sent_to_its_edit_screen(): void
    {
        $component = Livewire::test(FeatureGroupEdit::class)
            ->assertSee(__('admin.feature_groups.features_after_save'))
            ->assertDontSee('data-add-feature', false)
            ->set('form.name.uz', 'Savdo')
            ->set('form.name.en', 'Sales')
            ->set('form.sort_order', '4')
            ->call('save')
            ->assertHasNoErrors();

        $group = FeatureGroup::query()->sole();

        $component->assertRedirect(route('admin.feature-groups.edit', $group));
        $this->assertSame(['uz' => 'Savdo', 'en' => 'Sales'], $group->getTranslations('name'));
        $this->assertSame(4, $group->sort_order);
    }

    public function test_group_validation_requires_uz_name(): void
    {
        Livewire::test(FeatureGroupEdit::class)
            ->set('form.name.ru', 'Продажи')
            ->call('save')
            ->assertHasErrors(['form.name.uz' => 'required'])
            ->assertSee('data-tab-error', false);
    }

    public function test_edit_updates_the_group(): void
    {
        $group = FeatureGroup::factory()->create(['name' => ['uz' => 'Eski']]);

        Livewire::test(FeatureGroupEdit::class, ['featureGroup' => $group])
            ->set('form.name.uz', 'Yangi')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.feature-groups.index'));

        $this->assertSame('Yangi', $group->refresh()->getTranslation('name', 'uz'));
    }

    public function test_admin_can_add_a_feature_to_the_group(): void
    {
        $group = FeatureGroup::factory()->create();

        Livewire::test(FeatureGroupEdit::class, ['featureGroup' => $group])
            ->call('addFeature')
            ->assertSet('editingFeature', true)
            ->assertSee('data-feature-form', false)
            ->set('featureForm.name.uz', 'Oflayn rejim')
            ->assertSet('featureForm.slug', 'oflayn-rejim')
            ->set('featureForm.name.en', 'Offline mode')
            ->set('featureForm.description.en', 'Works without internet.')
            ->call('saveFeature')
            ->assertHasNoErrors()
            ->assertSet('editingFeature', false)
            ->assertSee(__('admin.feature_groups.feature_saved'))
            ->assertSee('data-row="oflayn-rejim"', false);

        $feature = Feature::query()->sole();
        $this->assertSame($group->id, $feature->feature_group_id);
        $this->assertSame(['uz' => 'Oflayn rejim', 'en' => 'Offline mode'], $feature->getTranslations('name'));
        $this->assertSame(['en' => 'Works without internet.'], $feature->getTranslations('description'));
    }

    public function test_feature_validation_requires_uz_name_and_unique_slug(): void
    {
        $group = FeatureGroup::factory()->create();
        Feature::factory()->create(['slug' => 'offline-mode']);

        Livewire::test(FeatureGroupEdit::class, ['featureGroup' => $group])
            ->call('addFeature')
            ->set('featureForm.slug', 'offline-mode')
            ->call('saveFeature')
            ->assertHasErrors(['featureForm.name.uz' => 'required', 'featureForm.slug' => 'unique'])
            ->assertSet('editingFeature', true);

        $this->assertSame(0, $group->features()->count());
    }

    public function test_feature_edit_keeps_the_slug(): void
    {
        $group = FeatureGroup::factory()->create();
        $feature = Feature::factory()->for($group, 'group')->create(['slug' => 'offline-mode', 'name' => ['uz' => 'Oflayn']]);

        Livewire::test(FeatureGroupEdit::class, ['featureGroup' => $group])
            ->call('editFeature', $feature->id)
            ->assertSet('featureForm.name.uz', 'Oflayn')
            ->set('featureForm.name.uz', 'Internetsiz ishlash')
            ->assertSet('featureForm.slug', 'offline-mode')
            ->call('saveFeature')
            ->assertHasNoErrors();

        $feature->refresh();
        $this->assertSame('offline-mode', $feature->slug);
        $this->assertSame('Internetsiz ishlash', $feature->getTranslation('name', 'uz'));
    }

    public function test_features_of_another_group_cannot_be_edited_here(): void
    {
        $group = FeatureGroup::factory()->create();
        $foreign = Feature::factory()->create();

        Livewire::test(FeatureGroupEdit::class, ['featureGroup' => $group])
            ->call('editFeature', $foreign->id)
            ->assertNotFound();
    }

    public function test_feature_can_be_deleted_after_confirmation(): void
    {
        $group = FeatureGroup::factory()->create();
        $feature = Feature::factory()->for($group, 'group')->create();

        Livewire::test(FeatureGroupEdit::class, ['featureGroup' => $group])
            ->call('confirmDeleteFeature', $feature->id)
            ->assertSee('data-delete-dialog', false)
            ->call('deleteFeature')
            ->assertSee(__('admin.feature_groups.feature_deleted'));

        $this->assertModelMissing($feature);
    }

    public function test_feature_delete_is_blocked_when_products_have_a_value(): void
    {
        $group = FeatureGroup::factory()->create();
        $feature = Feature::factory()->for($group, 'group')->create();
        Product::factory()->create()->features()->attach($feature, ['value' => FeatureValue::Yes]);

        Livewire::test(FeatureGroupEdit::class, ['featureGroup' => $group])
            ->call('confirmDeleteFeature', $feature->id)
            ->call('deleteFeature')
            ->assertSet('flashType', 'error')
            ->assertSee(__('admin.feature_groups.feature_delete_blocked', ['count' => 1]));

        $this->assertModelExists($feature);
    }

    public function test_group_delete_removes_an_empty_group(): void
    {
        $group = FeatureGroup::factory()->create();

        Livewire::test(FeatureGroupIndex::class)
            ->call('confirmDelete', $group->id)
            ->call('deleteConfirmed');

        $this->assertModelMissing($group);
    }

    public function test_group_delete_is_blocked_while_it_has_features(): void
    {
        $group = FeatureGroup::factory()->create();
        Feature::factory()->for($group, 'group')->create();

        Livewire::test(FeatureGroupIndex::class)
            ->call('confirmDelete', $group->id)
            ->call('deleteConfirmed')
            ->assertSee(__('admin.feature_groups.delete_blocked', ['count' => 1]));

        $this->assertModelExists($group);
    }
}
