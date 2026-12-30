<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Services\Authorization\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuthorizationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $permissions = collect([
                'mountains.manage', 'basecamps.manage', 'staff.manage', 'trails.manage',
                'regulations.manage', 'reservations.view', 'reservations.manage',
                'attendance.manage', 'inspections.manage', 'violations.review',
                'sanctions.issue', 'incidents.manage', 'audit.view', 'profile.manage',
                'reservations.create',
            ])->merge(PermissionCatalog::names())->unique()->mapWithKeys(fn (string $name) => [$name => Permission::firstOrCreate(
                ['name' => $name], ['description' => str_replace('.', ' ', $name)],
            )->id]);

            $mapping = [
                'super_admin' => $permissions->keys()->all(),
                'mountain_admin' => ['mountains.manage', 'basecamps.manage', 'staff.manage', 'trails.manage', 'regulations.manage', 'reservations.view', 'incidents.manage', 'audit.view'],
                'basecamp_admin' => ['basecamps.manage', 'staff.manage', 'trails.manage', 'regulations.manage', 'reservations.view', 'reservations.manage', 'attendance.manage', 'inspections.manage', 'violations.review', 'sanctions.issue', 'incidents.manage', 'audit.view'],
                // Counter staff record walk-in guests and verify their return.
                'basecamp_staff' => ['reservations.view', 'reservations.checkin', 'reservations.checkout', 'reservations.manage', 'attendance.manage', 'inspections.manage', 'incidents.manage'],
                'hiker' => ['profile.manage', 'reservations.create'],
            ];

            foreach (['mountain_admin', 'basecamp_admin', 'basecamp_staff'] as $name) {
                $mapping[$name][] = 'dashboard.view';
            }
            foreach (['mountain_admin', 'basecamp_admin'] as $name) {
                $mapping[$name] = array_merge($mapping[$name], ['users.view', 'users.create', 'users.update', 'users.delete', 'basecamp_staff.view', 'basecamp_staff.assign', 'basecamp_staff.revoke']);
            }
            // Higher administrators must possess the grants they delegate to lower roles.
            $mapping['basecamp_admin'] = array_values(array_unique(array_merge($mapping['basecamp_admin'], $mapping['basecamp_staff'], $mapping['hiker'])));
            $mapping['mountain_admin'] = array_values(array_unique(array_merge($mapping['mountain_admin'], $mapping['basecamp_admin'])));
            foreach ($mapping as $name => $names) {
                $role = Role::firstOrCreate(['name' => $name], ['label' => ucwords(str_replace('_', ' ', $name))]);
                // Add the baseline grants without removing grants configured by administrators.
                $role->permissions()->syncWithoutDetaching($permissions->only($names)->values()->all());
            }
        });
    }
}
