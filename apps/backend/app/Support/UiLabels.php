<?php

namespace App\Support;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\Lang;

/** Presentation labels only; never used for authorization or persisted identifiers. */
class UiLabels
{
    public static function role(Role $role): string
    {
        $key = 'roles.labels.'.$role->name;

        return Lang::has($key) ? __($key) : $role->label;
    }

    public static function module(string $module): string
    {
        $key = 'permissions.modules.'.$module;

        return Lang::has($key) ? __($key) : str_replace('_', ' ', $module);
    }

    public static function permissionDescription(Permission $permission): string
    {
        [$module, $action] = array_pad(explode('.', $permission->name, 2), 2, '');
        if ($permission->description === str_replace('.', ' ', $permission->name)
            && Lang::has('permissions.modules.'.$module)
            && Lang::has('permissions.actions.'.$action)) {
            return __('permissions.action_description', [
                'action' => __('permissions.actions.'.$action),
                'module' => self::module($module),
            ]);
        }

        return $permission->description ?: __('permissions.no_description');
    }
}
