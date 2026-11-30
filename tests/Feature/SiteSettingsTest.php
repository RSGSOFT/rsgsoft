<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\SettingsEdit;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_open_the_screen(): void
    {
        $this->get(route('admin.settings.index'))->assertRedirect();

        $this->actingAs(User::factory()->create())->get(route('admin.settings.index'))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.settings.index'))->assertOk()
            ->assertSee('data-admin-nav="settings"', false);
    }

    public function test_admin_saves_contacts_and_the_site_shows_them_at_once(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/ru/contact')->assertOk()->assertDontSee('+998 71 200 00 00');

        Livewire::test(SettingsEdit::class)
            ->set('form.phone', '+998 71 200 00 00')
            ->set('form.email', 'info@example.test')
            ->set('form.telegram', 'https://t.me/rsg_support')
            ->set('form.address.ru', 'Ташкент, Тестовая 1')
            ->set('form.working_hours.ru', 'Пн–Пт 9:00–18:00')
            ->set('form.requisites.ru', 'ООО Тест')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('saved', true);

        $this->assertSame(1, SiteSetting::count());
        $this->assertSame('rsg_support', SiteSetting::first()->telegram);

        $this->get('/ru/contact')->assertOk()
            ->assertSee('href="tel:+998712000000"', false)
            ->assertSee('href="mailto:info@example.test"', false)
            ->assertSee('href="https://t.me/rsg_support"', false)
            ->assertSee('Ташкент, Тестовая 1')
            ->assertSee('Пн–Пт 9:00–18:00')
            ->assertSee('ООО Тест')
            ->assertSee('id="contacts-title"', false);
    }

    public function test_a_second_save_updates_the_same_row(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        SiteSetting::factory()->create();

        Livewire::test(SettingsEdit::class)
            ->assertSet('form.phone', '+998 71 200 00 00')
            ->assertSet('form.address.en', 'Tashkent, Test 1')
            ->set('form.phone', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, SiteSetting::count());
        $this->assertNull(SiteSetting::first()->phone);
        $this->get('/en/contact')->assertDontSee('href="tel:', false);
    }

    public function test_invalid_values_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(SettingsEdit::class)
            ->set('form.phone', 'call me')
            ->set('form.email', 'not-an-email')
            ->set('form.telegram', 'a b')
            ->call('save')
            ->assertHasErrors(['form.phone', 'form.email', 'form.telegram'])
            ->assertSet('saved', false);

        $this->assertSame(0, SiteSetting::count());
    }

    public function test_values_are_escaped_on_the_site(): void
    {
        SiteSetting::factory()->create(['address' => ['en' => '<script>alert(1)</script>']]);

        $this->get('/en/contact')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_a_line_filled_only_in_uzbek_shows_in_other_languages(): void
    {
        SiteSetting::factory()->create(['address' => ['uz' => 'Toshkent, Sinov 1'], 'working_hours' => null, 'response_time' => null, 'requisites' => null]);

        $this->get('/en/contact')->assertOk()->assertSee('Toshkent, Sinov 1');
    }

    public function test_success_message_uses_the_response_time_and_telegram(): void
    {
        SiteSetting::factory()->create();

        $this->withSession(['lead_sent' => true])->get('/en/contact')->assertOk()
            ->assertSee('A manager will contact you within 15 minutes.')
            ->assertSee('@example_support');
    }

    public function test_phone_shows_in_the_header_and_footer_on_every_page(): void
    {
        SiteSetting::factory()->create();

        $this->assertSame(3, substr_count($this->get('/en/services')->assertOk()->getContent(), 'href="tel:+998712000000"'));
    }

    public function test_command_creates_an_admin_who_can_be_found_by_email(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Name', 'Owner')
            ->expectsQuestion('Email', 'owner@example.test')
            ->expectsQuestion('Password (at least 8 characters, hidden while you type)', 'secret-pass')
            ->expectsQuestion('Repeat the password', 'secret-pass')
            ->assertSuccessful();

        $user = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue($user->is_admin);
        $this->assertSame('Owner', $user->name);
    }

    public function test_command_rejects_a_short_or_mistyped_password(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Name', 'Owner')
            ->expectsQuestion('Email', 'owner@example.test')
            ->expectsQuestion('Password (at least 8 characters, hidden while you type)', 'secret-pass')
            ->expectsQuestion('Repeat the password', 'different')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}
