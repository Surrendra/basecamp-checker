<?php

namespace App\Services\Authorization;

use App\Models\Basecamp;
use App\Models\Mountain;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AccessScopeService
{
    public function isAdministrator(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->is_active && $user->roles()->where('is_active', true)->where('name', '!=', 'hiker')
            ->whereHas('permissions', fn ($q) => $q->where('name', 'dashboard.view'))->exists());
    }

    public function mountains(User $user): Builder
    {
        $query = Mountain::query();
        if (! $this->isAdministrator($user)) {
            return $query->whereRaw('1 = 0');
        }
        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query->where(function ($q) use ($user): void {
            $q->whereRaw('1 = 0');
            if ($user->hasRole('mountain_admin')) {
                $q->orWhereIn('id', $user->mountainAssignments()->where('is_active', true)->whereNull('revoked_at')->select('mountain_id'));
            }
            if ($user->hasRole('basecamp_admin') || $user->hasRole('basecamp_staff')) {
                $q->orWhereIn('id', Basecamp::query()->whereIn('id', $this->directBasecamps($user))->select('mountain_id'));
            }
        });
    }

    private function directBasecamps(User $user): Builder
    {
        return $user->basecampAssignments()->getQuery()->where('is_active', true)->whereNull('revoked_at')->select('basecamp_id');
    }

    public function basecamps(User $user): Builder
    {
        $query = Basecamp::query();
        if (! $this->isAdministrator($user)) {
            return $query->whereRaw('1 = 0');
        }
        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query->where(function ($q) use ($user): void {
            $q->whereRaw('1 = 0');
            if ($user->hasRole('mountain_admin')) {
                $q->orWhereIn('mountain_id', $user->mountainAssignments()->where('is_active', true)->whereNull('revoked_at')->select('mountain_id'));
            }
            if ($user->hasRole('basecamp_admin') || $user->hasRole('basecamp_staff')) {
                $q->orWhereIn('id', $this->directBasecamps($user));
            }
        });
    }

    public function accessibleMountainIds(User $user): array
    {
        return $this->mountains($user)->pluck('id')->all();
    }

    public function accessibleBasecampIds(User $user): array
    {
        return $this->basecamps($user)->pluck('id')->all();
    }

    public function canAccessMountain(User $user, int $id): bool
    {
        return $this->mountains($user)->whereKey($id)->exists();
    }

    public function canAccessBasecamp(User $user, int $id): bool
    {
        return $this->basecamps($user)->whereKey($id)->exists();
    }

    public function canManageMountain(User $user, int $id): bool
    {
        return $user->isSuperAdmin() || ($user->hasRole('mountain_admin') && $user->mountainAssignments()->where('mountain_id', $id)->where('is_active', true)->whereNull('revoked_at')->exists());
    }

    public function users(User $actor): Builder
    {
        $query = User::query();
        if ($actor->isSuperAdmin()) {
            return $query;
        }
        $basecamps = $this->accessibleBasecampIds($actor);
        $permissions = Permission::whereHas('roles', fn ($q) => $q->where('is_active', true)->whereHas('users', fn ($u) => $u->whereKey($actor->id)))->pluck('name')->all();

        // Full containment: never expose/manage accounts with an out-of-scope assignment.
        return $query->whereKeyNot($actor->id)
            ->whereDoesntHave('roles.permissions', fn ($q) => $q->whereNotIn('permissions.name', $permissions))
            ->whereDoesntHave('roles', fn ($q) => $q->whereNotIn('name', $actor->hasRole('mountain_admin') ? ['basecamp_admin', 'basecamp_staff', 'hiker'] : ['basecamp_staff', 'hiker']))
            ->whereHas('basecampAssignments', fn ($q) => $q->whereIn('basecamp_id', $basecamps))
            ->whereDoesntHave('basecampAssignments', fn ($q) => $q->whereNotIn('basecamp_id', $basecamps))
            ->whereDoesntHave('mountainAssignments', fn ($q) => $q->where('is_active', true)->whereNull('revoked_at'));
    }
}
