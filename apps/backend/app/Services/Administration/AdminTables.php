<?php

namespace App\Services\Administration;

use App\Http\Requests\Admin\TableRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserBasecamp;
use App\Models\UserMountain;
use App\Services\Authorization\AccessScopeService;
use App\Support\UiLabels;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AdminTables
{
    public function __construct(private AccessScopeService $scope) {}

    public function assignments(User $actor, string $type): Builder
    {
        $class = $type === 'mountain' ? UserMountain::class : UserBasecamp::class;
        $query = $class::query()->whereIn('user_id', $this->scope->users($actor)->select('users.id'));
        if ($type === 'basecamp') {
            return $query->whereIn('basecamp_id', $this->scope->basecamps($actor)->select('basecamps.id'));
        }
        if ($actor->isSuperAdmin()) {
            return $query;
        }

        if (! $actor->hasRole('mountain_admin')) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('mountain_id', $actor->mountainAssignments()->where('is_active', true)->whereNull('revoked_at')->select('mountain_id'));
    }

    public function response(TableRequest $request, string $resource): array
    {
        if ($resource === 'reservations') {
            return app(ReservationTables::class)->response($request);
        }
        if (in_array($resource, TrailAdministration::RESOURCES, true)) {
            return app(TrailTables::class)->response($request, $resource);
        }
        if (in_array($resource, ['mountains', 'basecamps'], true)) {
            return app(MasterDataTables::class)->response($request, $resource);
        }
        $actor = $request->user();
        $permission = match ($resource) {
            'users' => 'users.view', 'roles', 'role-matrix' => 'roles.view',
            'permissions' => 'permissions.view', 'mountain-assignments', 'basecamp-assignments' => 'basecamp_staff.view',
            default => abort(404),
        };
        Gate::authorize($permission);
        $query = match ($resource) {
            'users' => $this->scope->users($actor)->with(['roles', 'mountainAssignments.mountain', 'basecampAssignments.basecamp']),
            'roles' => Role::withCount('permissions'),
            'permissions', 'role-matrix' => Permission::query(),
            default => $this->assignments($actor, str_starts_with($resource, 'mountain') ? 'mountain' : 'basecamp'),
        };
        $total = (clone $query)->count();
        $search = $request->input('search.value');
        if ($search !== null && $search !== '') {
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($term, $resource): void {
                if ($resource === 'users') {
                    $q->where('name', 'like', $term)->orWhere('email', 'like', $term);
                } elseif ($resource === 'roles') {
                    $q->where('name', 'like', $term)->orWhere('label', 'like', $term);
                } elseif (in_array($resource, ['permissions', 'role-matrix'], true)) {
                    $q->where('name', 'like', $term)->orWhere('description', 'like', $term);
                } else {
                    $type = str_starts_with($resource, 'mountain') ? 'mountain' : 'basecamp';
                    $q->whereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term))
                        ->orWhereHas($type, fn ($r) => $r->where('name', 'like', $term));
                }
            });
        }
        $status = $request->input('filters.status');
        if ($status && in_array($resource, ['users', 'roles'], true)) {
            $query->where('is_active', $status === 'active');
        }
        if ($resource === 'users' && $request->filled('filters.role')) {
            $query->whereHas('roles', fn ($q) => $q->whereKey($request->integer('filters.role')));
        }
        if ($resource === 'permissions' && $request->filled('filters.module')) {
            $query->where('name', 'like', $request->input('filters.module').'.%');
        }
        if (str_ends_with($resource, '-assignments')) {
            $type = str_starts_with($resource, 'mountain') ? 'mountain' : 'basecamp';
            $query->with(['user.roles', $type === 'basecamp' ? 'basecamp.mountain' : 'mountain']);
            if ($status === 'active') {
                $query->where('is_active', true)->whereNull('revoked_at');
            } elseif ($status) {
                $query->where(fn ($q) => $q->where('is_active', false)->orWhereNotNull('revoked_at'));
            }
        }
        $matrixRoles = collect();
        if ($resource === 'role-matrix') {
            $matrixRoles = Role::whereIn('id', $request->input('filters.role_ids', []))->orderBy('id')->get();
            $query->with(['roles' => fn ($q) => $q->whereIn('roles.id', $matrixRoles->modelKeys())]);
        }
        $filtered = (clone $query)->count();
        $sorts = match ($resource) {
            'users' => [0 => 'name', 1 => 'email', 4 => 'is_active'],
            'roles' => [0 => 'name', 1 => 'label', 3 => 'permissions_count', 4 => 'is_active'],
            'permissions', 'role-matrix' => [0 => 'name', 1 => 'name', 2 => 'description'],
            default => [3 => 'assigned_at', 4 => 'is_active'],
        };
        foreach ($request->input('order', []) as $order) {
            if (! isset($sorts[(int) $order['column']])) {
                throw ValidationException::withMessages(['order' => __('ajax.invalid_sort')]);
            }
            $query->orderBy($sorts[(int) $order['column']], $order['dir']);
        }
        if (! $request->filled('order') && $resource === 'users' && $request->filled('filters.sort')) {
            $query->orderBy($request->input('filters.sort'), $request->input('filters.direction', 'asc'));
        }
        $rows = $query->orderBy('id')->offset($request->integer('start', 0))->limit($request->integer('length', 20))->get();

        return ['draw' => $request->integer('draw', 0), 'recordsTotal' => $total, 'recordsFiltered' => $filtered,
            'data' => $rows->map(fn ($row) => $this->row($row, $resource, $matrixRoles))->all()];
    }

    private function row($row, string $resource, $matrixRoles): array
    {
        if ($resource === 'users') {
            $scope = $row->isSuperAdmin() ? __('users.global_access') : $row->mountainAssignments->toBase()->where('is_active', true)->whereNull('revoked_at')->map(fn ($a) => $a->mountain->name)
                ->merge($row->basecampAssignments->where('is_active', true)->whereNull('revoked_at')->map(fn ($a) => $a->basecamp->name))->implode(', ');

            return ['id' => $row->id, 'name' => $row->name, 'email' => $row->email,
                'roles' => $row->roles->map(fn ($role) => UiLabels::role($role))->implode(', '), 'scope' => $scope,
                'status' => $row->is_active ? __('common.active') : __('common.inactive'), 'active' => $row->is_active,
                'actions' => view('admin.partials.user-actions', ['user' => $row])->render()];
        }
        if ($resource === 'roles') {
            return ['id' => $row->id, 'name' => $row->name, 'label' => UiLabels::role($row),
                'type' => in_array($row->name, AccessManager::SYSTEM_ROLES, true) ? __('roles.system_role') : __('roles.custom_role'),
                'count' => $row->permissions_count, 'status' => $row->is_active ? __('common.active') : __('common.disabled'),
                'active' => $row->is_active, 'actions' => view('admin.partials.role-actions', ['role' => $row])->render()];
        }
        if (in_array($resource, ['permissions', 'role-matrix'], true)) {
            $data = ['id' => $row->id, 'name' => $row->name, 'module' => UiLabels::module(explode('.', $row->name)[0]), 'description' => UiLabels::permissionDescription($row)];
            if ($resource === 'role-matrix') {
                foreach ($matrixRoles as $role) {
                    $data['role_'.$role->id] = $row->roles->contains('id', $role->id) ? __('roles.granted') : __('roles.not_granted');
                }
            }

            return $data;
        }
        $type = str_starts_with($resource, 'mountain') ? 'mountain' : 'basecamp';
        $active = $row->is_active && ! $row->revoked_at;

        return ['id' => $row->id, 'name' => $row->user->name, 'roles' => $row->user->roles->map(fn ($role) => UiLabels::role($role))->implode(', '),
            'resource' => $row->{$type}->name.($type === 'basecamp' ? ' · '.$row->basecamp->mountain->name : ''),
            'assigned_at' => $row->assigned_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? __('assignments.legacy'),
            'status' => $active ? __('common.active') : __('assignments.revoked'), 'active' => $active,
            'actions' => view('admin.partials.assignment-actions', ['assignment' => $row, 'type' => $type, 'active' => $active])->render()];
    }
}
