<?php

namespace App\Policies;

use App\Models\Mountain;
use App\Models\User;
use App\Services\Authorization\AccessScopeService;

class MountainPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('mountains.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('mountains.create') && $user->isSuperAdmin();
    }

    public function view(User $user, Mountain $resource): bool
    {
        return $user->hasPermission('mountains.view') && app(AccessScopeService::class)->canAccessMountain($user, $resource->id);
    }

    public function update(User $user, Mountain $resource): bool
    {
        return $user->hasPermission('mountains.update') && app(AccessScopeService::class)->canManageMountain($user, $resource->id);
    }

    public function deactivate(User $user, Mountain $resource): bool
    {
        return $user->hasPermission('mountains.delete') && app(AccessScopeService::class)->canManageMountain($user, $resource->id);
    }
}
