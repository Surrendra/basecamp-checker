<?php

namespace App\Policies;

use App\Models\TrailQuota;
use App\Models\User;
use App\Services\Authorization\AccessScopeService;

class TrailQuotaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('trail_quotas.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('trail_quotas.create') && app(AccessScopeService::class)->basecamps($user)->exists();
    }

    public function view(User $user, TrailQuota $record): bool
    {
        return $user->hasPermission('trail_quotas.view') && app(AccessScopeService::class)->canAccessBasecamp($user, $record->hikingTrail->basecamp_id);
    }

    public function update(User $user, TrailQuota $record): bool
    {
        return $user->hasPermission('trail_quotas.update') && app(AccessScopeService::class)->canAccessBasecamp($user, $record->hikingTrail->basecamp_id);
    }
}
