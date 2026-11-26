<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Services\Administration\AccessManager;
use App\Services\Authorization\PermissionCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RegisterReservationPermissions extends Command
{
    protected $signature = 'basecamp:register-reservation-permissions';

    protected $description = 'Register Phase 6 permission definitions without changing role grants';

    public function handle(AccessManager $access): int
    {
        DB::transaction(function () use ($access) {
            $access->lock();
            foreach (PermissionCatalog::names() as $name) {
                if (in_array($name, ['reservations.view', 'reservations.create', 'reservations.update', 'reservations.confirm', 'reservations.cancel'], true)) {
                    Permission::firstOrCreate(['name' => $name], ['description' => str_replace('.', ' ', $name)]);
                }
            }
        });
        $this->info('Reservation permission definitions registered; role grants preserved.');

        return self::SUCCESS;
    }
}
