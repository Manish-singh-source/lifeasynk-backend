<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {name} {email}';

    protected $description = 'Create a super admin account';

    public function handle(): int
    {
        $data = [
            'name' => $this->argument('name'),
            'email' => strtolower($this->argument('email')),
            'role' => Admin::ROLE,
            'password' => $this->secret('Password (at least 12 characters, letters and numbers)'),
        ];

        $validator = Validator::make($data, [
            'email' => ['required', 'email', 'unique:admins,email'],
            'password' => ['required', Password::min(12)->letters()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        Admin::create($data);

        $this->info('Super admin account created.');

        return self::SUCCESS;
    }
}
