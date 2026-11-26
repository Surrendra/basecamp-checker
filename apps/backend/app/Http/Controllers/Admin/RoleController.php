<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Administration\AccessManager;
use App\Support\AdminResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RoleController extends Controller
{
    public function index()
    {
        return view('admin.roles.index', ['roles' => Role::withCount('permissions')->orderBy('name')->paginate(20), 'matrixRoles' => Role::whereIn('name', AccessManager::SYSTEM_ROLES)->orderBy('id')->get()]);
    }

    public function create(Request $request)
    {
        Gate::authorize('create', Role::class);

        return view('admin.roles.form', ['fragment' => $request->header('X-Admin-Fragment') === 'form', 'record' => null, 'permissions' => Permission::orderBy('name')->get()]);
    }

    public function store(RoleRequest $request, AccessManager $manager)
    {
        $role = $manager->saveRole($request->user(), null, $request->validated());

        return AdminResponse::success($request, __('roles.created'), ['id' => $role->id], 'admin.roles.index', 201);
    }

    public function edit(Request $request, Role $role)
    {
        Gate::authorize('update', $role);

        return view('admin.roles.form', ['fragment' => $request->header('X-Admin-Fragment') === 'form', 'record' => $role, 'permissions' => Permission::orderBy('name')->get()]);
    }

    public function update(RoleRequest $request, Role $role, AccessManager $manager)
    {
        $manager->saveRole($request->user(), $role, $request->validated());

        return AdminResponse::success($request, __('roles.updated'), ['id' => $role->id], 'admin.roles.index', 200);
    }
}
