<?php

namespace App\Console\Commands;

use App\Actions\Admin\SaveAdminUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    /**
     * @var string
     */
    protected $signature = 'admin:create';

    /**
     * @var string
     */
    protected $description = 'Create an admin user, or reset the password of an existing one';

    public function handle(SaveAdminUser $saveAdminUser): int
    {
        $name = (string) $this->ask('Name', 'Admin');
        $email = (string) $this->ask('Email');
        $password = (string) $this->secret('Password (at least 8 characters, hidden while you type)');
        $repeated = (string) $this->secret('Repeat the password');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password, 'password_confirmation' => $repeated],
            ['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'min:8', 'confirmed']],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $saveAdminUser->handle($email, $password, $name);

        $this->info("Admin user ready: {$email}");

        return self::SUCCESS;
    }
}
