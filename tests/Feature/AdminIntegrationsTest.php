<?php

namespace Tests\Feature;

use App\Enums\IntegrationType;
use App\Livewire\Admin\Integrations\IntegrationEdit;
use App\Livewire\Admin\Integrations\IntegrationIndex;
use App\Models\Integration;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminIntegrationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_list_renders_with_type_labels(): void
    {
        Integration::factory()->ofType(IntegrationType::Fiscal)->create(['name' => 'Fiscal Connector']);

        $this->get(route('admin.integrations.index'))
            ->assertOk()
            ->assertSee('Fiscal Connector')
            ->assertSee(IntegrationType::Fiscal->label());
    }

    public function test_search_and_type_filter(): void
    {
        Integration::factory()->ofType(IntegrationType::Accounting)->create(['name' => 'Ledger Link']);
        Integration::factory()->ofType(IntegrationType::Payment)->create(['name' => 'Pay Bridge']);

        Livewire::test(IntegrationIndex::class)
            ->set('search', 'ledger')
            ->assertSee('Ledger Link')
            ->assertDontSee('Pay Bridge')
            ->set('search', '')
            ->set('type', 'payment')
            ->assertSee('Pay Bridge')
            ->assertDontSee('Ledger Link');
    }

    public function test_sorts_by_name_or_type(): void
    {
        Integration::factory()->ofType(IntegrationType::Payment)->create(['name' => 'Alpha Pay']);
        Integration::factory()->ofType(IntegrationType::Accounting)->create(['name' => 'Zeta Books']);

        Livewire::test(IntegrationIndex::class)
            ->assertSeeInOrder(['Alpha Pay', 'Zeta Books'])
            ->set('sort', 'type')
            ->assertSeeInOrder(['Zeta Books', 'Alpha Pay']);
    }

    public function test_admin_can_create_an_integration(): void
    {
        Livewire::test(IntegrationEdit::class)
            ->set('form.name', 'Test Connector')
            ->assertSet('form.slug', 'test-connector')
            ->set('form.type', 'fiscal')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.integrations.index'));

        $integration = Integration::query()->sole();
        $this->assertSame('test-connector', $integration->slug);
        $this->assertSame(IntegrationType::Fiscal, $integration->type);
    }

    public function test_validation_requires_name_type_and_unique_slug(): void
    {
        Integration::factory()->create(['slug' => 'taken']);

        Livewire::test(IntegrationEdit::class)
            ->set('form.slug', 'taken')
            ->set('form.type', 'unknown')
            ->call('save')
            ->assertHasErrors(['form.name' => 'required', 'form.slug' => 'unique', 'form.type']);
    }

    public function test_edit_keeps_the_slug(): void
    {
        $integration = Integration::factory()->create(['name' => 'Old', 'slug' => 'old']);

        Livewire::test(IntegrationEdit::class, ['integration' => $integration])
            ->set('form.name', 'Renamed')
            ->assertSet('form.slug', 'old')
            ->call('save')
            ->assertHasNoErrors();

        $integration->refresh();
        $this->assertSame('Renamed', $integration->name);
        $this->assertSame('old', $integration->slug);
    }

    public function test_delete_removes_an_unused_integration(): void
    {
        $integration = Integration::factory()->create();

        Livewire::test(IntegrationIndex::class)
            ->call('confirmDelete', $integration->id)
            ->call('deleteConfirmed');

        $this->assertModelMissing($integration);
    }

    public function test_delete_is_blocked_while_linked_to_products(): void
    {
        $integration = Integration::factory()->create();
        Product::factory()->create()->integrations()->attach($integration);

        Livewire::test(IntegrationIndex::class)
            ->call('confirmDelete', $integration->id)
            ->call('deleteConfirmed')
            ->assertSee(__('admin.integrations.delete_blocked', ['count' => 1]));

        $this->assertModelExists($integration);
    }
}
