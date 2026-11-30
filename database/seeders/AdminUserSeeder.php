<?php

namespace Database\Seeders;

use App\Actions\Admin\SaveAdminUser;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Create or update the first admin from ADMIN_* values in .env.
     */
    public function run(): void
    {
        $email = config('auth.first_admin.email');
        $password = config('auth.first_admin.password');

        if (blank($email) || blank($password)) {
            $this->command?->warn('ADMIN_EMAIL or ADMIN_PASSWORD is not set in .env; admin user not created.');

            return;
        }

        app(SaveAdminUser::class)->handle($email, $password, config('auth.first_admin.name'));

        $this->command?->info("Admin user ready: {$email}");
    }
}
