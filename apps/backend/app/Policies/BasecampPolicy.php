<?php

namespace App\Policies;

use App\Models\Basecamp;
use App\Models\User;
use App\Services\Authorization\AccessScopeService;

class BasecampPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('basecamps.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('basecamps.create') && ($user->isSuperAdmin() || ($user->hasRole('mountain_admin') && $user->mountainAssignments()->where('is_active', true)->whereNull('revoked_at')->exists()));
    }

    public function view(User $user, Basecamp $resource): bool
    {
        return $user->hasPermission('basecamps.view') && app(AccessScopeService::class)->canAccessBasecamp($user, $resource->id);
    }

    public function update(User $user, Basecamp $resource): bool
    {
        return $user->hasPermission('basecamps.update') && app(AccessScopeService::class)->canAccessBasecamp($user, $resource->id);
    }

    public function deactivate(User $user, Basecamp $resource): bool
    {
        return $user->hasPermission('basecamps.delete') && app(AccessScopeService::class)->canAccessBasecamp($user, $resource->id);
    }
}
