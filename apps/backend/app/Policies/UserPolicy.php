<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Authorization\AccessScopeService;

class UserPolicy
{
    public function update(User $actor, User $target): bool
    {
        return $actor->hasPermission('users.update') && app(AccessScopeService::class)->users($actor)->whereKey($target->id)->exists();
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->hasPermission('users.delete') && app(AccessScopeService::class)->users($actor)->whereKey($target->id)->exists();
    }
}
