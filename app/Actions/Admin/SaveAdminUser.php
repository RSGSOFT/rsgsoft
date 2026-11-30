<?php

namespace App\Actions\Admin;

use App\Models\User;

class SaveAdminUser
{
    /**
     * Creates the admin, or makes an existing user with this email an admin with this password.
     */
    public function handle(string $email, string $password, ?string $name = null): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->name = $name ?: ($user->name ?: 'Admin');
        $user->password = $password;
        $user->is_admin = true;
        $user->email_verified_at ??= now();
        $user->save();

        return $user;
    }
}
