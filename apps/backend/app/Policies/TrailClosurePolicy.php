<?php

namespace App\Policies;

use App\Models\TrailClosure;
use App\Models\User;
use App\Services\Authorization\AccessScopeService;

class TrailClosurePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('trail_closures.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('trail_closures.create') && app(AccessScopeService::class)->basecamps($user)->exists();
    }

    public function view(User $user, TrailClosure $record): bool
    {
        return $user->hasPermission('trail_closures.view') && app(AccessScopeService::class)->canAccessBasecamp($user, $record->hikingTrail->basecamp_id);
    }

    public function update(User $user, TrailClosure $record): bool
    {
        return $user->hasPermission('trail_closures.update') && app(AccessScopeService::class)->canAccessBasecamp($user, $record->hikingTrail->basecamp_id);
    }
}
