<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use PragmaRX\Google2FA\Google2FA;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {name} {email} {--role=super : super, support or finance}';

    protected $description = 'Create a staff account and show its authenticator secret';

    public function handle(Google2FA $google2fa): int
    {
        $data = [
            'name' => $this->argument('name'),
            'email' => strtolower($this->argument('email')),
            'role' => $this->option('role'),
            'password' => $this->secret('Password (at least 12 characters, letters and numbers)'),
        ];

        $validator = Validator::make($data, [
            'email' => ['required', 'email', 'unique:admins,email'],
            'role' => ['in:'.implode(',', Admin::ROLES)],
            'password' => ['required', Password::min(12)->letters()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $secret = $google2fa->generateSecretKey();
        Admin::create($data + ['two_factor_secret' => $secret]);

        $this->info('Staff account created.');
        $this->line("Add this key to an authenticator app (time based): {$secret}");
        $this->line($google2fa->getQRCodeUrl('LifeSync', $data['email'], $secret));
        $this->warn('The key is shown only once.');

        return self::SUCCESS;
    }
}
