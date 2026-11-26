<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MasterDataRequest;
use App\Http\Requests\Admin\MasterIndexRequest;
use App\Http\Requests\Admin\MasterStatusRequest;
use App\Models\Basecamp;
use App\Services\Administration\MasterData;
use App\Services\Administration\MasterDataTables;
use App\Services\Authorization\AccessScopeService;
use App\Support\AdminResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MasterDataController extends Controller
{
    public function index(MasterIndexRequest $request, MasterData $master)
    {
        $resource = $request->route('resource');
        $query = $master->query($request->user(), $resource);
        MasterDataTables::filter($query, $resource, $request->input('search'), $request->input('status'), $request->input('mountain_id'));
        $mountains = app(AccessScopeService::class)->mountains($request->user())->orderBy('name')->limit(20)->get();
        if ($request->filled('mountain_id')) {
            $selected = app(AccessScopeService::class)->mountains($request->user())->find($request->integer('mountain_id'));
            if ($selected) {
                $mountains = $mountains->push($selected)->unique('id');
            }
        }

        return view('admin.master.index', ['resource' => $resource, 'records' => $query->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
            'mountains' => $mountains]);
    }

    public function create(Request $request, MasterData $master)
    {
        $resource = $request->route('resource');
        Gate::authorize('create', $master->model($resource));

        return $this->form($request, $master, $resource);
    }

    public function edit(Request $request, MasterData $master)
    {
        $resource = $request->route('resource');
        $record = $master->record($request->user(), $resource, (int) $request->route('record'));
        Gate::authorize('update', $record);

        return $this->form($request, $master, $resource, $record);
    }

    private function form(Request $request, MasterData $master, string $resource, $record = null)
    {
        $mountains = collect();
        if ($resource === 'basecamps') {
            $mountains = $record ? collect([$record->mountain]) : $master->parentMountains($request->user())->orderBy('name')->limit(20)->get();
            // Keep a valid submitted selection visible after classic validation redirects.
            if (! $record && is_scalar(old('mountain_id')) && old('mountain_id')) {
                $selected = $master->parentMountains($request->user())->find(old('mountain_id'));
                if ($selected) {
                    $mountains = $mountains->push($selected)->unique('id');
                }
            }
        }

        return view('admin.master.form', ['resource' => $resource, 'record' => $record, 'mountains' => $mountains,
            'fragment' => $request->header('X-Admin-Fragment') === 'form']);
    }

    public function show(Request $request, MasterData $master, AccessScopeService $scope)
    {
        $resource = $request->route('resource');
        $record = $master->record($request->user(), $resource, (int) $request->route('record'));
        Gate::authorize('view', $record);
        $basecamps = null;
        if ($resource === 'mountains' && $request->user()->can('viewAny', Basecamp::class)) {
            $basecamps = $scope->basecamps($request->user())->where('mountain_id', $record->id)->orderBy('name')->paginate(20);
        }

        return view('admin.master.show', compact('resource', 'record', 'basecamps'));
    }

    public function store(MasterDataRequest $request, MasterData $master)
    {
        $resource = $request->route('resource');
        $record = $master->save($request->user(), $resource, null, $request->validated());

        return AdminResponse::success($request, __('master.created'), ['id' => $record->id], 'admin.'.$resource.'.index', 201);
    }

    public function update(MasterDataRequest $request, MasterData $master)
    {
        $resource = $request->route('resource');
        $record = $master->save($request->user(), $resource, (int) $request->route('record'), $request->validated());

        return AdminResponse::success($request, __('master.updated'), ['id' => $record->id], 'admin.'.$resource.'.index');
    }

    public function status(MasterStatusRequest $request, MasterData $master)
    {
        $resource = $request->route('resource');
        $record = $master->status($request->user(), $resource, (int) $request->route('record'), $request->validated('status'));

        return AdminResponse::success($request, __('master.status_updated'), ['id' => $record->id, 'status' => $record->status], 'admin.'.$resource.'.index');
    }
}
