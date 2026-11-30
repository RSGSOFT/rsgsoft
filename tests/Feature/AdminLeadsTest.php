<?php

namespace Tests\Feature;

use App\Actions\Admin\Leads\UpdateLead;
use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Leads\LeadEdit;
use App\Livewire\Admin\Leads\LeadIndex;
use App\Models\Edition;
use App\Models\Lead;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLeadsTest extends TestCase
{
    use RefreshDatabase;

    // ---- Access ----

    public function test_guest_is_redirected_to_login(): void
    {
        $lead = Lead::factory()->create();

        $this->get(route('admin.leads.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.leads.edit', $lead))->assertRedirect(route('admin.login'));
    }

    public function test_non_admin_gets_403(): void
    {
        $lead = Lead::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.leads.index'))->assertForbidden();
        $this->get(route('admin.leads.edit', $lead))->assertForbidden();
    }

    public function test_components_recheck_admin_access(): void
    {
        $lead = Lead::factory()->create();
        $this->actingAs(User::factory()->create());

        Livewire::test(LeadIndex::class)->assertForbidden();
        Livewire::test(LeadEdit::class, ['lead' => $lead])->assertForbidden();
    }

    public function test_admin_can_open_list_and_lead(): void
    {
        $lead = Lead::factory()->create(['name' => 'Aziz Karimov']);
        $this->actingAsAdmin();

        $this->get(route('admin.leads.index'))
            ->assertOk()
            ->assertSeeLivewire(LeadIndex::class)
            ->assertSee('data-admin-nav="leads"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Aziz Karimov');

        $this->get(route('admin.leads.edit', $lead))
            ->assertOk()
            ->assertSeeLivewire(LeadEdit::class)
            ->assertSee('Aziz Karimov');
    }

    public function test_there_are_no_create_or_delete_routes_for_leads(): void
    {
        $this->actingAsAdmin();

        $this->get('/admin/leads/create')->assertNotFound();
        $this->get('/admin/leads/999999/edit')->assertNotFound();
        $this->assertFalse(method_exists(LeadIndex::class, 'confirmDelete'));
        $this->assertFalse(method_exists(LeadIndex::class, 'deleteConfirmed'));
    }

    // ---- List ----

    public function test_list_is_newest_first_with_status_pills(): void
    {
        $this->actingAsAdmin();
        Lead::factory()->create(['name' => 'Older Lead', 'created_at' => now()->subDays(2)]);
        Lead::factory()->withStatus(LeadStatus::Won)->create(['name' => 'Newer Lead', 'created_at' => now()->subHour()]);

        Livewire::test(LeadIndex::class)
            ->assertSeeInOrder(['Newer Lead', 'Older Lead'])
            ->assertSee('data-lead-status="won"', false)
            ->assertSee('data-lead-status="new"', false)
            ->assertSee(LeadStatus::Won->label());
    }

    public function test_search_matches_name_phone_email_and_company(): void
    {
        $this->actingAsAdmin();
        Lead::factory()->create(['name' => 'Aziz Karimov', 'phone' => '+998901112233', 'email' => null, 'company' => null]);
        Lead::factory()->create(['name' => 'Olga Petrova', 'phone' => '+998935556677', 'email' => 'olga@example.test', 'company' => 'Market Plus']);

        Livewire::test(LeadIndex::class)
            ->set('search', 'karimov')
            ->assertSee('Aziz Karimov')
            ->assertDontSee('Olga Petrova')
            ->set('search', '93555')
            ->assertSee('Olga Petrova')
            ->assertDontSee('Aziz Karimov')
            ->set('search', 'olga@example')
            ->assertSee('Olga Petrova')
            ->assertDontSee('Aziz Karimov')
            ->set('search', 'market plus')
            ->assertSee('Olga Petrova')
            ->assertDontSee('Aziz Karimov');
    }

    public function test_filters_by_status_type_product_and_vendor(): void
    {
        $this->actingAsAdmin();
        $vendor = Vendor::factory()->create();
        $product = Product::factory()->for($vendor)->create();

        Lead::factory()->forProduct($product, LeadType::Demo)->withStatus(LeadStatus::InProgress)->create(['name' => 'Demo Lead']);
        Lead::factory()->create(['name' => 'Contact Lead', 'type' => LeadType::Contact]);

        Livewire::test(LeadIndex::class)
            ->set('status', 'in_progress')
            ->assertSee('Demo Lead')
            ->assertDontSee('Contact Lead')
            ->set('status', '')
            ->set('type', 'contact')
            ->assertSee('Contact Lead')
            ->assertDontSee('Demo Lead')
            ->set('type', '')
            ->set('product', (string) $product->id)
            ->assertSee('Demo Lead')
            ->assertDontSee('Contact Lead')
            ->set('product', '')
            ->set('vendor', (string) $vendor->id)
            ->assertSee('Demo Lead')
            ->assertDontSee('Contact Lead')
            ->set('vendor', '')
            ->set('status', 'mars')
            ->set('type', 'nope')
            ->assertSee('Demo Lead')
            ->assertSee('Contact Lead');
    }

    public function test_leads_of_a_deleted_product_can_still_be_filtered(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['name' => 'Gone Product']);
        Lead::factory()->forProduct($product)->create(['name' => 'Kept Lead']);
        Lead::factory()->create(['name' => 'Other Lead']);
        $product->delete();

        Livewire::test(LeadIndex::class)
            ->assertSee('Gone Product ('.__('admin.leads.product_deleted').')')
            ->set('product', (string) $product->id)
            ->assertSee('Kept Lead')
            ->assertDontSee('Other Lead');
    }

    public function test_date_range_filter_is_inclusive_and_ignores_bad_dates(): void
    {
        $this->actingAsAdmin();
        Lead::factory()->create(['name' => 'March First', 'created_at' => Carbon::parse('2026-03-01 00:10')]);
        Lead::factory()->create(['name' => 'March Tenth', 'created_at' => Carbon::parse('2026-03-10 23:50')]);
        Lead::factory()->create(['name' => 'March Twelfth', 'created_at' => Carbon::parse('2026-03-12 09:00')]);

        Livewire::test(LeadIndex::class)
            ->set('dateFrom', '2026-03-01')
            ->set('dateTo', '2026-03-10')
            ->assertSee('March First')
            ->assertSee('March Tenth')
            ->assertDontSee('March Twelfth')
            ->set('dateFrom', '2026-03-11')
            ->set('dateTo', '')
            ->assertSee('March Twelfth')
            ->assertDontSee('March Tenth')
            ->set('dateFrom', '2026-02-31')
            ->set('dateTo', 'yesterday')
            ->assertSee('March First')
            ->assertSee('March Twelfth');
    }

    public function test_reset_filters_clears_everything(): void
    {
        $this->actingAsAdmin();
        Lead::factory()->create(['name' => 'Listed Lead', 'type' => LeadType::Contact]);

        Livewire::test(LeadIndex::class)
            ->set('type', 'demo')
            ->assertDontSee('Listed Lead')
            ->call('resetFilters')
            ->assertSet('type', '')
            ->assertSee('Listed Lead');
    }

    public function test_list_paginates(): void
    {
        $this->actingAsAdmin();
        Lead::factory()->count(12)->create();

        Livewire::test(LeadIndex::class)
            ->set('perPage', 10)
            ->assertSee(__('admin.common.results', ['from' => 1, 'to' => 10, 'total' => 12]));
    }

    public function test_bad_query_values_fall_back_to_defaults(): void
    {
        $this->actingAsAdmin();
        Lead::factory()->create(['name' => 'Still Listed']);

        $this->get('/admin/leads?per_page=abc&status=mars&product=x&from=2026-99-99')
            ->assertOk()
            ->assertSee('Still Listed');
    }

    // ---- Lead screen ----

    public function test_lead_screen_shows_submitted_fields_relations_utm_and_telegram_time(): void
    {
        $this->actingAsAdmin();
        $vendor = Vendor::factory()->create(['name' => 'Vendor One']);
        $product = Product::factory()->for($vendor)->create(['name' => 'Product One']);
        $edition = Edition::factory()->for($product)->create(['name' => 'Plan Pro']);
        $lead = Lead::factory()->forEdition($edition)->withUtm()->create([
            'name' => 'Aziz Karimov',
            'phone' => '+998 90 111 22 33',
            'company' => 'Market Plus',
            'email' => 'aziz@example.test',
            'message' => "Line one\nLine two",
            'source_url' => 'https://soft.rsg.uz/ru/products/one',
            'telegram_sent_at' => Carbon::parse('2026-11-04 10:15'),
        ]);

        Livewire::test(LeadEdit::class, ['lead' => $lead])
            ->assertSee('Aziz Karimov')
            ->assertSee('href="tel:+998901112233"', false)
            ->assertSee('Market Plus')
            ->assertSee('aziz@example.test')
            ->assertSee('Line one')
            ->assertSee('Product One')
            ->assertSee(route('admin.products.edit', $product), false)
            ->assertSee('Plan Pro')
            ->assertSee('Vendor One')
            ->assertSee('utm_source: google')
            ->assertSee('04.11.2026 10:15')
            ->assertSee('href="https://soft.rsg.uz/ru/products/one"', false)
            ->assertSet('form.status', 'new');
    }

    public function test_unsent_lead_and_non_http_source_are_shown_as_text(): void
    {
        $this->actingAsAdmin();
        $lead = Lead::factory()->create(['source_url' => 'javascript:alert(1)']);

        Livewire::test(LeadEdit::class, ['lead' => $lead])
            ->assertSee(__('admin.leads.telegram_not_sent'))
            ->assertDontSee('href="javascript:', false);
    }

    public function test_admin_changes_status_and_note(): void
    {
        $this->actingAsAdmin();
        $lead = Lead::factory()->create();

        Livewire::test(LeadEdit::class, ['lead' => $lead])
            ->set('form.status', 'in_progress')
            ->set('form.manager_note', '  Called back, sending offer.  ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.leads.index'));

        $lead->refresh();
        $this->assertSame(LeadStatus::InProgress, $lead->status);
        $this->assertSame('Called back, sending offer.', $lead->manager_note);

        Livewire::test(LeadEdit::class, ['lead' => $lead])
            ->set('form.manager_note', '   ')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($lead->refresh()->manager_note);
    }

    public function test_invalid_status_and_long_note_are_rejected(): void
    {
        $this->actingAsAdmin();
        $lead = Lead::factory()->create();

        Livewire::test(LeadEdit::class, ['lead' => $lead])
            ->set('form.status', 'paid')
            ->set('form.manager_note', str_repeat('a', 5001))
            ->call('save')
            ->assertHasErrors(['form.status', 'form.manager_note'])
            ->assertNoRedirect();

        Livewire::test(LeadEdit::class, ['lead' => $lead])
            ->set('form.status', '')
            ->call('save')
            ->assertHasErrors(['form.status' => 'required']);

        $this->assertSame(LeadStatus::New, $lead->refresh()->status);
    }

    public function test_lead_id_is_locked(): void
    {
        $this->actingAsAdmin();
        $lead = Lead::factory()->create();
        $other = Lead::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(LeadEdit::class, ['lead' => $lead])->set('leadId', $other->id);
    }

    public function test_customer_fields_cannot_be_changed_through_the_screen(): void
    {
        $this->actingAsAdmin();
        $lead = Lead::factory()->create(['name' => 'Original Name', 'phone' => '+998901112233']);

        Livewire::test(LeadEdit::class, ['lead' => $lead])
            ->set('form.status', 'won')
            ->set('form.name', 'Hacked Name')
            ->set('form.phone', '000')
            ->set('form.telegram_sent_at', '2020-01-01 00:00:00')
            ->call('save')
            ->assertHasNoErrors();

        $lead->refresh();
        $this->assertSame(LeadStatus::Won, $lead->status);
        $this->assertSame('Original Name', $lead->name);
        $this->assertSame('+998901112233', $lead->phone);
        $this->assertNull($lead->telegram_sent_at);
    }

    public function test_update_action_changes_only_status_and_note(): void
    {
        $lead = Lead::factory()->forProduct()->create(['name' => 'Original Name']);
        $before = $lead->only(['type', 'product_id', 'vendor_id', 'name', 'phone', 'email', 'source_url', 'ip_hash', 'telegram_sent_at']);

        app(UpdateLead::class)->handle($lead, LeadStatus::Spam, 'Bot');

        $lead->refresh();
        $this->assertSame(LeadStatus::Spam, $lead->status);
        $this->assertSame('Bot', $lead->manager_note);
        $this->assertEquals($before, $lead->only(array_keys($before)));
    }

    // ---- Dashboard widget ----

    public function test_dashboard_widget_counts_today_last_seven_days_and_statuses(): void
    {
        $this->travelTo(Carbon::parse('2026-11-04 15:00'));
        $this->actingAsAdmin();

        Lead::factory()->count(2)->create(['created_at' => Carbon::parse('2026-11-04 09:00')]);
        Lead::factory()->withStatus(LeadStatus::Won)->create(['created_at' => Carbon::parse('2026-11-03 23:59')]);
        Lead::factory()->withStatus(LeadStatus::Spam)->create(['created_at' => Carbon::parse('2026-10-29 00:00')]);
        // Eight days ago: outside the 7-day window.
        Lead::factory()->withStatus(LeadStatus::Lost)->create(['created_at' => Carbon::parse('2026-10-28 23:59')]);

        Livewire::test(Dashboard::class)
            ->assertSee('data-leads-today="2"', false)
            ->assertSee('data-leads-last-days="4"', false)
            ->assertSee('data-status-count="new:2"', false)
            ->assertSee('data-status-count="won:1"', false)
            ->assertSee('data-status-count="spam:1"', false)
            ->assertSee('data-status-count="lost:1"', false)
            ->assertSee('data-status-count="in_progress:0"', false);
    }

    public function test_dashboard_lists_the_latest_five_leads_with_links(): void
    {
        $this->actingAsAdmin();

        $leads = collect(range(1, 6))->map(fn (int $i) => Lead::factory()->create([
            'name' => 'Lead Number '.$i,
            'created_at' => now()->subMinutes(10 - $i),
        ]));

        Livewire::test(Dashboard::class)
            ->assertSeeInOrder(['Lead Number 6', 'Lead Number 5', 'Lead Number 4', 'Lead Number 3', 'Lead Number 2'])
            ->assertDontSee('Lead Number 1')
            ->assertSee(route('admin.leads.edit', $leads->last()), false);
    }

    public function test_dashboard_without_leads_shows_zeroes(): void
    {
        $this->actingAsAdmin();

        Livewire::test(Dashboard::class)
            ->assertSee('data-leads-today="0"', false)
            ->assertSee('data-no-leads', false);
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }
}
