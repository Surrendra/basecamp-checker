<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\Administration\AccessManager;
use App\Services\Administration\AuditWriter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateSuperAdministrator extends Command
{
    protected $signature = 'admin:create-super';

    protected $description = 'Create the first super administrator using an interactive, hidden password prompt';

    public function handle(AccessManager $manager, AuditWriter $audit): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Use an interactive terminal.');

            return self::FAILURE;
        }
        $name = $this->ask('Name');
        $email = $this->ask('Email');
        $password = $this->secret('Password (at least 12 characters)');
        $confirmation = $this->secret('Confirm password');
        $validator = Validator::make(['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation], [
            'name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'], 'password' => ['required', 'confirmed', Password::min(12)],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        return DB::transaction(function () use ($manager, $audit, $name, $email, $password): int {
            $manager->lock();
            $role = Role::where('name', 'super_admin')->where('is_active', true)->first();
            if (! $role) {
                $this->error('Run AuthorizationSeeder first.');

                return self::FAILURE;
            }
            if (User::where('is_active', true)->whereHas('roles', fn ($q) => $q->whereKey($role->id))->exists()) {
                $this->error('An active super administrator already exists. Use the dashboard.');

                return self::FAILURE;
            }
            $user = User::create(['name' => $name, 'email' => $email, 'password' => $password, 'is_active' => true]);
            $user->roles()->attach($role);
            $audit->record($user, 'user.bootstrap_created', $user, [], ['is_active' => true]);
            $audit->record($user, 'user.role_assigned', $user, [], ['role_id' => $role->id]);
            $this->info('First super administrator created.');

            return self::SUCCESS;
        });
    }
}
