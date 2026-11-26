<?php

namespace App\Services\Authorization;

class PermissionCatalog
{
    public const MODULES = [
        'dashboard' => ['view'], 'users' => ['view', 'create', 'update', 'delete'],
        'roles' => ['view', 'create', 'update', 'delete'], 'permissions' => ['view', 'assign'],
        'mountains' => ['view', 'create', 'update', 'delete'], 'basecamps' => ['view', 'create', 'update', 'delete'],
        'trails' => ['view', 'create', 'update', 'delete'],
        'trail_quotas' => ['view', 'create', 'update'], 'trail_closures' => ['view', 'create', 'update'],
        'basecamp_staff' => ['view', 'assign', 'revoke'],
        'reservations' => ['view', 'create', 'update', 'confirm', 'cancel', 'checkin', 'checkout'],
        'inspections' => ['view', 'create', 'verify'], 'violations' => ['view', 'create', 'verify'],
        'sanctions' => ['view', 'issue'], 'reports' => ['view'], 'settings' => ['view', 'update'],
    ];

    public static function names(): array
    {
        $names = [];
        foreach (self::MODULES as $module => $actions) {
            foreach ($actions as $action) {
                $names[] = "$module.$action";
            }
        }

        return $names;
    }
}
