<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OptionRequest;
use App\Models\Basecamp;
use App\Models\Role;
use App\Services\Administration\AccessManager;
use App\Services\Administration\TrailAdministration;
use App\Services\Authorization\AccessScopeService;
use App\Support\UiLabels;
use Illuminate\Support\Facades\Gate;

class OptionController extends Controller
{
    public function __invoke(OptionRequest $request, string $resource, AccessScopeService $scope, AccessManager $manager)
    {
        $actor = $request->user();
        $context = $request->input('context', 'assignment');
        if (str_starts_with($context, 'trail-')) {
            $query = match ($resource) {
                'mountains' => $scope->mountains($actor), 'basecamps' => $scope->basecamps($actor), 'trails' => app(TrailAdministration::class)->query($actor, 'trails'), default => abort(404)
            };
            if ($request->filled('q')) {
                $query->where('name', 'like', '%'.$request->input('q').'%');
            }
            $page = $query->orderBy('name')->orderBy('id')->simplePaginate(20);

            return response()->json(['results' => $page->getCollection()->map(fn ($row) => ['id' => (string) $row->id, 'text' => $row->name]), 'pagination' => ['more' => $page->hasMorePages()]]);
        }
        if ($resource === 'mountains' && in_array($context, ['master-parent', 'master-filter'], true)) {
            if ($context === 'master-parent') {
                Gate::authorize('create', Basecamp::class);
            } else {
                Gate::authorize('basecamps.view');
            }
        } elseif ($resource === 'roles' && in_array($context, ['filter', 'matrix'], true)) {
            Gate::authorize($context === 'filter' ? 'users.view' : 'roles.view');
        } else {
            abort_unless($actor->can('basecamp_staff.assign') || $actor->can('users.create') || $actor->can('users.update'), 403);
        }
        $query = match ($resource) {
            'users' => $scope->users($actor),
            'roles' => $context === 'assignment' ? $manager->assignableRoles($actor) : Role::query(),
            'basecamps' => $scope->basecamps($actor),
            'mountains' => $scope->mountains($actor),
            default => abort(404),
        };
        if ($resource === 'users') {
            Gate::authorize('basecamp_staff.assign');
        }
        if (str_starts_with($context, 'trail-')) {
            $query = match ($resource) {
                'mountains' => $scope->mountains($actor), 'basecamps' => $scope->basecamps($actor), 'trails' => app(TrailAdministration::class)->query($actor, 'trails'), default => abort(404)
            };
            if ($request->filled('q')) {
                $query->where('name', 'like', '%'.$request->input('q').'%');
            }
            $page = $query->orderBy('name')->orderBy('id')->simplePaginate(20);

            return response()->json(['results' => $page->getCollection()->map(fn ($row) => ['id' => (string) $row->id, 'text' => $row->name]), 'pagination' => ['more' => $page->hasMorePages()]]);
        }
        if ($resource === 'mountains' && $context !== 'master-filter' && ! $actor->isSuperAdmin()) {
            $query->whereIn('id', $actor->mountainAssignments()->where('is_active', true)->whereNull('revoked_at')->select('mountain_id'));
            if (! $actor->hasRole('mountain_admin')) {
                $query->whereRaw('1 = 0');
            }
        }
        if ($q = $request->input('q')) {
            $query->where(function ($query) use ($q, $resource): void {
                $query->where('name', 'like', '%'.$q.'%');
                if ($resource === 'users') {
                    $query->orWhereHas('roles', fn ($roles) => $roles->where('name', 'like', '%'.$q.'%')->orWhere('label', 'like', '%'.$q.'%'));
                }
                if ($resource === 'roles') {
                    $query->orWhere('label', 'like', '%'.$q.'%');
                }
            });
        }
        if ($resource === 'users') {
            $query->with('roles');
        }
        if ($resource === 'basecamps') {
            $query->with('mountain');
        }
        $page = $query->orderBy('name')->orderBy('id')->simplePaginate(20);

        return response()->json(['results' => $page->getCollection()->map(fn ($row) => [
            'id' => (string) $row->id,
            'text' => match ($resource) {
                'roles' => UiLabels::role($row),
                'users' => $row->name.' · '.$row->roles->map(fn ($role) => UiLabels::role($role))->implode(', '),
                'basecamps' => $row->name.' · '.$row->mountain->name,
                default => $row->name,
            },
        ])->values(), 'pagination' => ['more' => $page->hasMorePages()]]);
    }
}
