<?php

namespace Tests\Feature;

use App\Livewire\Admin\HardwareTypes\HardwareTypeEdit;
use App\Livewire\Admin\HardwareTypes\HardwareTypeIndex;
use App\Models\HardwareType;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminHardwareTypesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_list_renders_with_missing_languages(): void
    {
        HardwareType::factory()->create(['name' => ['uz' => 'Skaner', 'en' => 'Scanner']]);

        $this->get(route('admin.hardware-types.index'), ['Accept-Language' => 'uz'])
            ->assertOk()
            ->assertSee('Skaner')
            ->assertSee('data-missing-locales="ru"', false);
    }

    public function test_search_matches_any_locale(): void
    {
        HardwareType::factory()->create(['slug' => 'scale', 'name' => ['uz' => 'Tarozi', 'ru' => 'Весы', 'en' => 'Scale']]);
        HardwareType::factory()->create(['slug' => 'printer', 'name' => ['uz' => 'Printer', 'ru' => 'Принтер', 'en' => 'Printer']]);

        Livewire::test(HardwareTypeIndex::class)
            ->set('search', 'Весы')
            ->assertSee('data-row="scale"', false)
            ->assertDontSee('data-row="printer"', false);
    }

    public function test_admin_can_create_a_hardware_type(): void
    {
        Livewire::test(HardwareTypeEdit::class)
            ->set('form.name.uz', 'Yorliq printeri')
            ->assertSet('form.slug', 'yorliq-printeri')
            ->set('form.name.en', 'Label printer')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.hardware-types.index'));

        $type = HardwareType::query()->sole();
        $this->assertSame('yorliq-printeri', $type->slug);
        $this->assertSame(['uz' => 'Yorliq printeri', 'en' => 'Label printer'], $type->getTranslations('name'));
    }

    public function test_validation_requires_uz_name_and_unique_slug(): void
    {
        HardwareType::factory()->create(['slug' => 'scale']);

        Livewire::test(HardwareTypeEdit::class)
            ->set('form.slug', 'scale')
            ->call('save')
            ->assertHasErrors(['form.name.uz' => 'required', 'form.slug' => 'unique']);
    }

    public function test_edit_keeps_the_slug(): void
    {
        $type = HardwareType::factory()->create(['slug' => 'pda', 'name' => ['uz' => 'PDA']]);

        Livewire::test(HardwareTypeEdit::class, ['hardwareType' => $type])
            ->set('form.name.uz', 'PDA terminal')
            ->assertSet('form.slug', 'pda')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('pda', $type->refresh()->slug);
        $this->assertSame('PDA terminal', $type->getTranslation('name', 'uz'));
    }

    public function test_delete_removes_an_unused_hardware_type(): void
    {
        $type = HardwareType::factory()->create();

        Livewire::test(HardwareTypeIndex::class)
            ->call('confirmDelete', $type->id)
            ->call('deleteConfirmed');

        $this->assertModelMissing($type);
    }

    public function test_delete_is_blocked_while_linked_to_products(): void
    {
        $type = HardwareType::factory()->create();
        Product::factory()->create()->hardwareTypes()->attach($type);

        Livewire::test(HardwareTypeIndex::class)
            ->call('confirmDelete', $type->id)
            ->call('deleteConfirmed')
            ->assertSee(__('admin.hardware_types.delete_blocked', ['count' => 1]));

        $this->assertModelExists($type);
    }
}
