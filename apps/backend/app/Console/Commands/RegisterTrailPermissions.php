<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Services\Administration\AccessManager;
use App\Services\Authorization\PermissionCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RegisterTrailPermissions extends Command
{
    protected $signature = 'basecamp:register-trail-permissions';

    protected $description = 'Register Phase 5 permission definitions without changing role grants';

    public function handle(AccessManager $access): int
    {
        DB::transaction(function () use ($access) {
            $access->lock();
            foreach (PermissionCatalog::names() as $name) {
                if (in_array(explode('.', $name)[0], ['trails', 'trail_quotas', 'trail_closures'], true)) {
                    Permission::firstOrCreate(['name' => $name], ['description' => str_replace('.', ' ', $name)]);
                }
            }
        });
        $this->info('Trail permission definitions registered; role grants preserved.');

        return self::SUCCESS;
    }
}
