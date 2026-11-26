<?php

namespace App\Policies;

use App\Models\HikingTrail;
use App\Models\User;
use App\Services\Authorization\AccessScopeService;

class HikingTrailPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('trails.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('trails.create') && app(AccessScopeService::class)->basecamps($user)->exists();
    }

    public function view(User $user, HikingTrail $record): bool
    {
        return $user->hasPermission('trails.view') && app(AccessScopeService::class)->canAccessBasecamp($user, $record->basecamp_id);
    }

    public function update(User $user, HikingTrail $record): bool
    {
        return $user->hasPermission('trails.update') && app(AccessScopeService::class)->canAccessBasecamp($user, $record->basecamp_id);
    }

    public function deactivate(User $user, HikingTrail $record): bool
    {
        return $user->hasPermission('trails.delete') && app(AccessScopeService::class)->canAccessBasecamp($user, $record->basecamp_id);
    }
}
