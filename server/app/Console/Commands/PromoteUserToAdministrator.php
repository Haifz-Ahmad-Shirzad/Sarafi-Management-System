<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class PromoteUserToAdministrator extends Command
{
    protected $signature = 'sarafi:make-admin {email : Email address of the existing user}';

    protected $description = 'Grant administrator access to an existing user';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('No user exists with that email. Register the account first.');

            return self::FAILURE;
        }

        $role = Role::where('slug', 'admin')->first();
        if (! $role) {
            $this->error('Administrator role is missing. Run php artisan db:seed first.');

            return self::FAILURE;
        }

        $user->roles()->syncWithoutDetaching([$role->id]);
        $this->info("Administrator access granted to {$user->email}.");

        return self::SUCCESS;
    }
}
