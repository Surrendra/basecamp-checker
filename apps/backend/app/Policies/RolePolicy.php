<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function create(User $user): bool
    {
        return $user->isSuperAdmin() && $user->hasPermission('roles.create');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->isSuperAdmin() && $user->hasPermission('roles.update');
    }
}
