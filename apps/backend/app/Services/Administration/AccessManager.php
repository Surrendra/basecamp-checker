<?php

namespace App\Services\Administration;

use App\Models\Mountain;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserBasecamp;
use App\Models\UserMountain;
use App\Services\Authorization\AccessScopeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AccessManager
{
    public const SYSTEM_ROLES = ['super_admin', 'mountain_admin', 'basecamp_admin', 'basecamp_staff', 'hiker'];

    public function __construct(private AccessScopeService $scope, private AuditWriter $audit) {}

    /** Serialize access mutations, including last-super-admin checks and role/scope races. */
    public function lock(): void
    {
        Role::query()->orderBy('id')->lockForUpdate()->get();
    }

    public function assignableRoles(User $actor)
    {
        $query = Role::query()->where('is_active', true);
        if ($actor->isSuperAdmin()) {
            return $query;
        }
        $names = $actor->hasRole('mountain_admin') ? ['basecamp_admin', 'basecamp_staff', 'hiker'] : ['basecamp_staff', 'hiker'];

        return $query->whereIn('name', $names)->whereDoesntHave('permissions', fn ($q) => $q->whereNotIn('name', $this->permissionNames($actor)));
    }

    private function permissionNames(User $actor): array
    {
        return Permission::whereHas('roles', fn ($q) => $q->where('is_active', true)->whereHas('users', fn ($u) => $u->whereKey($actor->id)))->pluck('name')->all();
    }

    public function saveUser(User $actor, ?User $target, array $data): User
    {
        return DB::transaction(function () use ($actor, $target, $data): User {
            $this->lock();
            $actor = $actor->fresh();
            if ($target) {
                $target = $target->fresh();
                Gate::forUser($actor)->authorize('update', $target);
            } else {
                Gate::forUser($actor)->authorize('users.create');
            }
            $roleIds = array_map('intval', $data['roles']);
            abort_unless($this->assignableRoles($actor)->whereIn('id', $roleIds)->count() === count($roleIds), 403, __('users.role_exceeds_authority'));
            $names = Role::whereIn('id', $roleIds)->pluck('name')->all();
            if ($target && $target->id === $actor->id && ($target->roles()->pluck('roles.id')->sort()->values()->all() !== collect($roleIds)->sort()->values()->all())) {
                throw ValidationException::withMessages(['roles' => __('users.self_role')]);
            }
            if (in_array('mountain_admin', $names) && ! $data['mountains']) {
                throw ValidationException::withMessages(['mountains' => __('users.mountain_required')]);
            }
            if ((in_array('basecamp_admin', $names) || in_array('basecamp_staff', $names)) && ! $data['basecamps']) {
                throw ValidationException::withMessages(['basecamps' => __('users.basecamp_required')]);
            }
            if ($data['mountains'] && ! in_array('mountain_admin', $names)) {
                throw ValidationException::withMessages(['mountains' => __('users.mountain_role_required')]);
            }
            if ($data['basecamps'] && ! array_intersect(['basecamp_admin', 'basecamp_staff'], $names)) {
                throw ValidationException::withMessages(['basecamps' => __('users.basecamp_role_required')]);
            }
            foreach ($data['mountains'] as $id) {
                abort_unless($this->scope->canManageMountain($actor, (int) $id), 403);
            }
            foreach ($data['basecamps'] as $id) {
                abort_unless($this->scope->canAccessBasecamp($actor, (int) $id), 403);
            }
            if ($target?->isSuperAdmin() && (! $data['is_active'] || ! in_array('super_admin', $names))) {
                $this->guardLastSuper($target);
            }
            $new = ! $target;
            $target ??= new User;
            $oldActive = $target->is_active;
            $target->fill(collect($data)->only(['name', 'email', 'is_active'])->all());
            if (! empty($data['password'])) {
                $target->password = $data['password'];
            }
            $target->save();
            $this->audit->record($actor, $new ? 'user.created' : 'user.updated', $target, $new ? [] : ['is_active' => $oldActive], ['is_active' => $target->is_active, 'profile_changed' => true, 'password_changed' => ! empty($data['password'])]);
            $before = $target->roles()->pluck('roles.id')->all();
            $target->roles()->sync($roleIds);
            foreach (array_diff($roleIds, $before) as $id) {
                $this->audit->record($actor, 'user.role_assigned', $target, [], ['role_id' => $id]);
            }
            foreach (array_diff($before, $roleIds) as $id) {
                $this->audit->record($actor, 'user.role_revoked', $target, ['role_id' => $id]);
            }
            foreach (['mountain' => $data['mountains'], 'basecamp' => $data['basecamps']] as $type => $ids) {
                $relation = $type === 'mountain' ? $target->mountainAssignments() : $target->basecampAssignments();
                $current = $relation->where('is_active', true)->whereNull('revoked_at')->pluck($type.'_id')->all();
                if (array_diff($ids, $current)) {
                    Gate::forUser($actor)->authorize('basecamp_staff.assign');
                }
                if (array_diff($current, $ids)) {
                    Gate::forUser($actor)->authorize('basecamp_staff.revoke');
                }
            }
            $this->syncAssignments($actor, $target, 'mountain', $data['mountains']);
            $this->syncAssignments($actor, $target, 'basecamp', $data['basecamps']);
            if (! empty($data['password']) || ! $target->is_active) {
                DB::table('sessions')->where('user_id', $target->id)->delete();
            }

            return $target;
        });
    }

    private function guardLastSuper(User $target): void
    {
        if (! User::where('is_active', true)->whereKeyNot($target->id)->whereHas('roles', fn ($q) => $q->where('name', 'super_admin')->where('is_active', true))->exists()) {
            throw ValidationException::withMessages(['is_active' => __('users.last_super')]);
        }
    }

    public function deactivate(User $actor, User $target): void
    {
        DB::transaction(function () use ($actor, $target): void {
            $this->lock();
            $actor = $actor->fresh();
            $target = $target->fresh();
            Gate::forUser($actor)->authorize('delete', $target);
            if ($target->isSuperAdmin()) {
                $this->guardLastSuper($target);
            }
            $target->update(['is_active' => false]);
            DB::table('sessions')->where('user_id', $target->id)->delete();
            $this->audit->record($actor, 'user.deactivated', $target, ['is_active' => true], ['is_active' => false]);
        });
    }

    public function assignment(User $actor, User $target, string $type, int $id, bool $active): void
    {
        DB::transaction(function () use ($actor, $target, $type, $id, $active): void {
            $this->lock();
            $actor = $actor->fresh();
            $target = $target->fresh();
            Gate::forUser($actor)->authorize($active ? 'basecamp_staff.assign' : 'basecamp_staff.revoke');
            abort_unless($this->scope->users($actor)->whereKey($target->id)->exists(), 403);
            abort_unless(in_array($type, ['mountain', 'basecamp'], true), 404);
            abort_if($actor->id === $target->id, 403, __('assignments.self_assignment'));
            $class = $type === 'mountain' ? UserMountain::class : UserBasecamp::class;
            $column = $type.'_id';
            if ($type === 'mountain') {
                abort_unless(Mountain::whereKey($id)->exists() && $this->scope->canManageMountain($actor, $id), 403);
                abort_unless($target->roles()->where('name', 'mountain_admin')->where('is_active', true)->exists(), 422, __('assignments.requires_mountain_admin'));
            } else {
                abort_unless($this->scope->canAccessBasecamp($actor, $id), 403);
                abort_unless($target->roles()->whereIn('name', ['basecamp_admin', 'basecamp_staff'])->where('is_active', true)->exists(), 422, __('assignments.requires_basecamp_role'));
            }
            $row = $class::firstOrNew(['user_id' => $target->id, $column => $id]);
            if ($active && $row->exists && $row->is_active && ! $row->revoked_at) {
                throw ValidationException::withMessages(['resource_id' => __('assignments.already_active')]);
            }
            if (! $active && (! $row->exists || ! $row->is_active)) {
                abort(404);
            }
            $row->fill(['assigned_by' => $actor->id, 'is_active' => $active, 'assigned_at' => $active ? now() : $row->assigned_at, 'revoked_at' => $active ? null : now()])->save();
            $this->audit->record($actor, $active ? 'assignment.granted' : 'assignment.revoked', $row, [], [$column => $id, 'is_active' => $active]);
        });
    }

    private function syncAssignments(User $actor, User $target, string $type, array $ids): void
    {
        $class = $type === 'mountain' ? UserMountain::class : UserBasecamp::class;
        $column = $type.'_id';
        $existing = $class::where('user_id', $target->id)->get();
        foreach ($existing as $row) {
            if ($row->is_active && ! in_array($row->$column, $ids)) {
                $this->writeAssignment($actor, $row, false, $column);
            }
        }
        foreach ($ids as $id) {
            $row = $existing->firstWhere($column, $id) ?? new $class(['user_id' => $target->id, $column => $id]);
            if (! $row->exists || ! $row->is_active || $row->revoked_at) {
                $this->writeAssignment($actor, $row, true, $column);
            }
        }
    }

    private function writeAssignment(User $actor, $row, bool $active, string $column): void
    {
        $row->fill(['is_active' => $active, 'revoked_at' => $active ? null : now()]);
        if ($active) {
            $row->fill(['assigned_at' => now(), 'assigned_by' => $actor->id]);
        }
        $row->save();
        $this->audit->record($actor, $active ? 'assignment.granted' : 'assignment.revoked', $row, [], [$column => $row->$column, 'is_active' => $active]);
    }

    public function saveRole(User $actor, ?Role $role, array $data): Role
    {
        return DB::transaction(function () use ($actor, $role, $data): Role {
            $this->lock();
            $actor = $actor->fresh();
            Gate::forUser($actor)->authorize($role ? 'update' : 'create', $role ?? Role::class);
            Gate::forUser($actor)->authorize('permissions.assign');
            if ($role && in_array($role->name, self::SYSTEM_ROLES, true) && ($data['name'] !== $role->name || ! $data['is_active'])) {
                throw ValidationException::withMessages(['name' => __('roles.system_protected')]);
            }
            $role ??= new Role;
            $role->fill(collect($data)->only(['name', 'label', 'is_active'])->all())->save();
            $before = $role->permissions()->pluck('permissions.id')->all();
            $role->permissions()->sync($data['permissions']);
            $this->audit->record($actor, 'role.saved', $role, [], ['is_active' => $role->is_active]);
            foreach (array_diff($data['permissions'], $before) as $id) {
                $this->audit->record($actor, 'role.permission_assigned', $role, [], ['permission_id' => (int) $id]);
            }
            foreach (array_diff($before, $data['permissions']) as $id) {
                $this->audit->record($actor, 'role.permission_revoked', $role, ['permission_id' => (int) $id]);
            }

            return $role;
        });
    }
}
