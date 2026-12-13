<?php

namespace App\Console\Commands;

use App\Domains\Identity\StaffRole;
use App\Models\User;
use Illuminate\Console\Command;

class GrantStaffRole extends Command
{
    protected $signature = 'user:grant-role {email} {role : super_admin, admin, moderator or analyst}';

    protected $description = 'Give a registered user a staff role';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        $role = StaffRole::tryFrom($this->argument('role'));

        if (! $user || ! $role) {
            $this->error($user ? 'Unknown role.' : 'No user with that email address.');

            return self::FAILURE;
        }

        $this->call('db:seed', ['--class' => 'RoleSeeder', '--force' => true]);
        $user->assignRole($role->value);
        $this->info("{$user->email} is now {$role->value}.");

        return self::SUCCESS;
    }
}
