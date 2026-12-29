<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateOfficer extends Command
{
    protected $signature = 'officer:create {email} {--name=Officer} {--admin : Can change the settings}';

    protected $description = 'Create a staff account. The first one is always an admin';

    public function handle(): int
    {
        $email = $this->argument('email');

        if (User::where('email', $email)->exists()) {
            $this->error("A user with {$email} already exists.");

            return self::FAILURE;
        }

        $password = $this->secret('Password (min 8 characters)');

        if (strlen((string) $password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        // Without an admin nobody could open the settings.
        $admin = $this->option('admin') || User::doesntExist();

        User::create(['name' => $this->option('name'), 'email' => $email, 'password' => $password, 'is_admin' => $admin]);
        $this->info(($admin ? 'Admin' : 'Staff')." account {$email} created.");

        return self::SUCCESS;
    }
}
