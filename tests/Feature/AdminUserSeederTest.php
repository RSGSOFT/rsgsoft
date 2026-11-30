<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_admin_from_config(): void
    {
        config(['auth.first_admin' => [
            'name' => 'Owner',
            'email' => 'owner@example.test',
            'password' => 'secret-test-pass',
        ]]);

        $this->seed(AdminUserSeeder::class);

        $user = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue($user->is_admin);
        $this->assertTrue(Hash::check('secret-test-pass', $user->password));
    }

    public function test_it_promotes_existing_user_without_duplicating(): void
    {
        User::factory()->create(['email' => 'owner@example.test']);
        config(['auth.first_admin' => [
            'name' => null,
            'email' => 'owner@example.test',
            'password' => 'secret-test-pass',
        ]]);

        $this->seed(AdminUserSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertTrue(User::first()->is_admin);
    }

    public function test_it_skips_when_credentials_are_missing(): void
    {
        config(['auth.first_admin' => ['name' => null, 'email' => null, 'password' => null]]);

        $this->seed(AdminUserSeeder::class);

        $this->assertSame(0, User::count());
    }

    public function test_new_users_are_not_admins_by_default(): void
    {
        $this->assertFalse(User::factory()->create()->fresh()->is_admin);
        $this->assertTrue(User::factory()->admin()->create()->fresh()->is_admin);
    }
}
