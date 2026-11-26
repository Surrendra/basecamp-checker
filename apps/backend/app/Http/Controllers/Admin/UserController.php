<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserIndexRequest;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Administration\AccessManager;
use App\Services\Authorization\AccessScopeService;
use App\Support\AdminResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index(UserIndexRequest $request, AccessScopeService $scope)
    {
        $query = $scope->users($request->user())->with(['roles', 'mountainAssignments.mountain', 'basecampAssignments.basecamp']);
        if ($search = $request->string('search')->toString()) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
        }
        if (in_array($request->query('status'), ['active', 'inactive'], true)) {
            $query->where('is_active', $request->query('status') === 'active');
        }
        if ($request->filled('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('roles.id', $request->query('role')));
        }
        $sort = in_array($request->query('sort'), ['name', 'email', 'created_at'], true) ? $request->query('sort') : 'name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        return view('admin.users.index', ['users' => $query->orderBy($sort, $direction)->orderBy('id')->paginate(20)->withQueryString(), 'roles' => Role::whereKey($request->input('role'))->get()]);
    }

    private function form(Request $request, ?User $user, AccessManager $manager, AccessScopeService $scope)
    {
        $actor = $request->user();
        $roles = $manager->assignableRoles($actor);
        $mountains = $scope->mountains($actor);
        if (! $actor->isSuperAdmin()) {
            $mountains->whereIn('id', $actor->mountainAssignments()->where('is_active', true)->whereNull('revoked_at')->select('mountain_id'));
            if (! $actor->hasRole('mountain_admin')) {
                $mountains->whereRaw('1 = 0');
            }
        }
        $basecamps = $scope->basecamps($actor);
        $selectedRoles = old('roles', $user?->roles()->pluck('roles.id')->all() ?? []);
        $selectedMountains = old('mountains', $user?->mountainAssignments()->where('is_active', true)->whereNull('revoked_at')->pluck('mountain_id')->all() ?? []);
        $selectedBasecamps = old('basecamps', $user?->basecampAssignments()->where('is_active', true)->whereNull('revoked_at')->pluck('basecamp_id')->all() ?? []);

        return view('admin.users.form', [
            'fragment' => $request->header('X-Admin-Fragment') === 'form', 'record' => $user,
            'roles' => (clone $roles)->whereIn('id', $selectedRoles)->get()->merge((clone $roles)->orderBy('name')->limit(20)->get()),
            'mountains' => (clone $mountains)->whereIn('id', $selectedMountains)->get()->merge((clone $mountains)->orderBy('name')->limit(20)->get()),
            'basecamps' => (clone $basecamps)->whereIn('id', $selectedBasecamps)->get()->merge((clone $basecamps)->orderBy('name')->limit(20)->get()),
        ]);
    }

    public function create(Request $request, AccessManager $manager, AccessScopeService $scope)
    {
        return $this->form($request, null, $manager, $scope);
    }

    public function store(UserRequest $request, AccessManager $manager)
    {
        $user = $manager->saveUser($request->user(), null, $request->validated());

        return AdminResponse::success($request, __('users.created'), ['id' => $user->id], 'admin.users.index', 201);
    }

    public function edit(Request $request, User $user, AccessManager $manager, AccessScopeService $scope)
    {
        Gate::authorize('update', $user);

        return $this->form($request, $user, $manager, $scope);
    }

    public function update(UserRequest $request, User $user, AccessManager $manager)
    {
        $manager->saveUser($request->user(), $user, $request->validated());

        return AdminResponse::success($request, __('users.updated'), ['id' => $user->id], 'admin.users.index', 200);
    }

    public function destroy(Request $request, User $user, AccessManager $manager)
    {
        $manager->deactivate($request->user(), $user);

        return AdminResponse::success($request, __('users.deactivated'), ['id' => $user->id], 'admin.users.index', 200);
    }
}
