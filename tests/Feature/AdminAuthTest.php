<?php

namespace Tests\Feature;

use App\Actions\Admin\AttemptAdminLogin;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Login;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Drawer\Utils;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSeeLivewire(Login::class)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('wire:model="remember"', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_login_page_follows_accept_language_without_locale_prefix(): void
    {
        $this->get('/admin/login', ['Accept-Language' => 'ru-RU,ru;q=0.9'])
            ->assertOk()
            ->assertSee('<html lang="ru">', false)
            ->assertSee(__('admin.login.heading', [], 'ru'));
    }

    public function test_login_page_falls_back_to_default_locale_for_unsupported_language(): void
    {
        $this->get('/admin/login', ['Accept-Language' => 'de-DE'])
            ->assertSee('<html lang="uz">', false);
    }

    public function test_admin_can_log_in(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::test(Login::class)
            ->set('email', $admin->email)
            ->set('password', 'password')
            ->set('remember', true)
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->remember_token);
    }

    public function test_login_regenerates_the_session(): void
    {
        $admin = User::factory()->admin()->create();
        $before = session()->getId();

        Livewire::test(Login::class)
            ->set('email', $admin->email)
            ->set('password', 'password')
            ->call('login');

        $this->assertNotSame($before, session()->getId());
    }

    public function test_non_admin_cannot_log_in_and_gets_generic_error(): void
    {
        $user = User::factory()->create();

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors('email')
            ->assertSee(__('admin.login.failed'))
            ->assertNoRedirect();

        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected_with_the_same_error(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::test(Login::class)
            ->set('email', $admin->email)
            ->set('password', 'wrong-password')
            ->call('login')
            ->assertHasErrors('email')
            ->assertSee(__('admin.login.failed'));

        $this->assertGuest();
    }

    public function test_email_and_password_are_required(): void
    {
        Livewire::test(Login::class)
            ->call('login')
            ->assertHasErrors(['email' => 'required', 'password' => 'required']);
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $admin = User::factory()->admin()->create();
        $component = Livewire::test(Login::class)->set('email', $admin->email);

        for ($i = 0; $i < AttemptAdminLogin::MAX_ATTEMPTS; $i++) {
            $component->set('password', 'wrong-password')->call('login')
                ->assertSee(__('admin.login.failed'));
        }

        // The correct password is refused while locked out.
        $component->set('password', 'password')->call('login')
            ->assertHasErrors('email')
            ->assertSee(Str::before(__('admin.login.throttle'), ':seconds'))
            ->assertNoRedirect();

        $this->assertGuest();
    }

    public function test_rate_limit_is_cleared_after_successful_login(): void
    {
        $admin = User::factory()->admin()->create();
        $key = app(AttemptAdminLogin::class)->throttleKey($admin->email, '127.0.0.1');
        RateLimiter::hit($key);
        RateLimiter::hit($key);

        Livewire::test(Login::class)
            ->set('email', $admin->email)
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame(0, RateLimiter::attempts($key));
    }

    public function test_signed_in_admin_visiting_login_is_sent_to_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(Login::class)->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_log_out(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_guest_is_redirected_from_dashboard_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_non_admin_gets_403_on_dashboard(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertForbidden();
    }

    public function test_dashboard_component_rechecks_admin_access(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Dashboard::class)->assertForbidden();
    }

    public function test_admin_sees_dashboard_with_layout(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Test Admin']);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSeeLivewire(Dashboard::class)
            ->assertSee('Test Admin')
            ->assertSee('data-admin-sidebar-toggle', false)
            ->assertSee('data-leads-widget', false)
            ->assertSee('action="'.route('admin.logout').'"', false)
            ->assertSee(__('admin.nav.products'))
            ->assertSee(__('admin.nav.leads'));
    }

    public function test_login_is_rate_limited_per_ip_across_different_emails(): void
    {
        $component = Livewire::test(Login::class);

        for ($i = 0; $i < AttemptAdminLogin::MAX_ATTEMPTS_PER_IP; $i++) {
            $component->set('email', "user{$i}@example.test")
                ->set('password', 'wrong-password')
                ->call('login')
                ->assertSee(__('admin.login.failed'));
        }

        $admin = User::factory()->admin()->create();

        // A fresh email from the same IP is refused, even with the correct password.
        $component->set('email', $admin->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors('email')
            ->assertSee(Str::before(__('admin.login.throttle'), ':seconds'))
            ->assertNoRedirect();

        $this->assertGuest();
    }

    public function test_per_ip_lockout_does_not_block_another_ip(): void
    {
        $action = app(AttemptAdminLogin::class);

        for ($i = 0; $i < AttemptAdminLogin::MAX_ATTEMPTS_PER_IP; $i++) {
            RateLimiter::hit($action->ipThrottleKey('203.0.113.10'));
        }

        $admin = User::factory()->admin()->create();
        $request = Request::create('/admin/login', 'POST', server: ['REMOTE_ADDR' => '198.51.100.20']);
        $request->setLaravelSession(app('session.store'));

        $action->handle(['email' => $admin->email, 'password' => 'password'], $request);

        $this->assertAuthenticatedAs($admin);
    }

    public function test_rate_limit_keys_do_not_contain_the_raw_email(): void
    {
        $action = app(AttemptAdminLogin::class);

        $this->assertStringNotContainsString('admin@example.test', $action->throttleKey('Admin@Example.test', '127.0.0.1'));
        $this->assertStringNotContainsString('127.0.0.1', $action->ipThrottleKey('127.0.0.1'));
    }

    public function test_successful_login_does_not_clear_the_per_ip_counter(): void
    {
        $admin = User::factory()->admin()->create();
        $ipKey = app(AttemptAdminLogin::class)->ipThrottleKey('127.0.0.1');
        RateLimiter::hit($ipKey);

        Livewire::test(Login::class)
            ->set('email', $admin->email)
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame(1, RateLimiter::attempts($ipKey));
    }

    public function test_logout_without_csrf_token_is_rejected(): void
    {
        // Tests skip CSRF by default; this subclass turns the real check back on.
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $this->actingAs(User::factory()->admin()->create());

        $this->post('/admin/logout')->assertStatus(419);

        $this->assertAuthenticated();
    }

    public function test_dashboard_update_is_forbidden_after_admin_is_demoted(): void
    {
        $admin = User::factory()->admin()->create();
        $snapshot = $this->dashboardSnapshotFor($admin);

        $admin->forceFill(['is_admin' => false])->save();

        $this->livewireUpdate($snapshot)->assertForbidden();
    }

    public function test_dashboard_update_requires_login_after_logout(): void
    {
        $admin = User::factory()->admin()->create();
        $snapshot = $this->dashboardSnapshotFor($admin);

        Auth::guard('web')->logout();

        $this->livewireUpdate($snapshot)->assertRedirect(route('admin.login'));
    }

    public function test_dashboard_update_still_works_for_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $snapshot = $this->dashboardSnapshotFor($admin);

        $this->livewireUpdate($snapshot)->assertOk();
    }

    /**
     * Load the real /admin page and return the Dashboard component snapshot, so its memo carries the /admin path.
     *
     * @return array<string, mixed>
     */
    private function dashboardSnapshotFor(User $admin): array
    {
        $html = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

        $snapshot = Utils::extractAttributeDataFromHtml($html, 'wire:snapshot');
        $this->assertSame('admin', $snapshot['memo']['path']);

        return $snapshot;
    }

    /**
     * Send a real Livewire update request ($refresh) through the HTTP stack, including persistent middleware.
     *
     * @param  array<string, mixed>  $snapshot
     */
    private function livewireUpdate(array $snapshot): TestResponse
    {
        app('livewire')->flushState();

        $payload = [
            'components' => [[
                'snapshot' => json_encode($snapshot),
                'calls' => [['method' => '$refresh', 'params' => [], 'path' => '']],
                'updates' => [],
            ]],
        ];

        // Same headers as Livewire's own fetch(): a JSON body, X-Livewire, and no "Accept: application/json".
        return $this->call('POST', app('livewire')->getUpdateUri(), server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_LIVEWIRE' => '1',
        ], content: json_encode($payload));
    }
}
