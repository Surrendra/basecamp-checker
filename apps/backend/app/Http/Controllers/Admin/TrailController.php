<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TrailRequest;
use App\Models\Reservation;
use App\Models\TrailClosure;
use App\Services\Administration\ReservationAdministration;
use App\Services\Administration\TrailAdministration;
use App\Services\Administration\TrailGpx;
use App\Services\Authorization\AccessScopeService;
use App\Support\AdminResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TrailController extends Controller
{
    public function gpx(Request $request, TrailAdministration $s)
    {
        $record = $s->record($request->user(), 'trails', (int) $request->route('record'));
        Gate::authorize('view', $record);
        $content = app(TrailGpx::class)->content($record->gpx_path);

        return response($content)->header('Content-Type', 'application/gpx+xml')->header('Content-Disposition', 'attachment; filename="trail-'.$record->id.'.gpx"')->header('X-Content-Type-Options', 'nosniff')->header('Cache-Control', 'private, no-store');
    }

    public function index(TrailRequest $request, TrailAdministration $s)
    {
        $resource = $request->route('resource');
        $q = $s->query($request->user(), $resource);
        $s->filter($q, $resource, $request->validated(), $request->input('search'));

        return view('admin.trails.index', ['resource' => $resource, 'records' => $q->orderBy('id')->paginate(20)->withQueryString(), 'service' => $s]);
    }

    public function create(Request $request, TrailAdministration $s)
    {
        Gate::authorize('create', $s->model($request->route('resource')));

        return $this->form($request, $s);
    }

    public function edit(Request $request, TrailAdministration $s)
    {
        $record = $s->record($request->user(), $request->route('resource'), (int) $request->route('record'));
        Gate::authorize('update', $record);
        if ($record instanceof TrailClosure && $record->starts_at->lte(now('UTC'))) {
            throw ValidationException::withMessages(['starts_at' => __('trails.started')]);
        }

        return $this->form($request, $s, $record);
    }

    private function form(Request $request, TrailAdministration $s, $record = null)
    {
        $resource = $request->route('resource');
        $parent = $resource === 'trails' ? 'basecamp_id' : 'hiking_trail_id';
        $q = $resource === 'trails' ? app(AccessScopeService::class)->basecamps($request->user()) : $s->query($request->user(), 'trails');
        $options = $q->orderBy('name')->limit(20)->get();
        $selected = $record?->$parent ?? old($parent);
        if (is_scalar($selected) && $selected) {
            $row = (clone $q)->find($selected);
            if ($row) {
                $options = $options->push($row)->unique('id');
            }
        }

        return view('admin.trails.form', compact('resource', 'record', 'options', 'parent') + ['fragment' => $request->header('X-Admin-Fragment') === 'form']);
    }

    public function show(Request $request, TrailAdministration $s)
    {
        $resource = $request->route('resource');
        $record = $s->record($request->user(), $resource, (int) $request->route('record'));
        Gate::authorize('view', $record);
        $related = [];
        if ($resource === 'trails') {
            foreach (['trail_quotas', 'trail_closures'] as $child) {
                if ($request->user()->can('viewAny', $s->model($child))) {
                    $related[$child] = $s->query($request->user(), $child)->where('hiking_trail_id', $record->id)->orderBy('id')->paginate(10, ['*'], $child.'_page')->withQueryString();
                }
            }
        }

        $gpx = null;
        if ($resource === 'trails' && $record->gpx_path) {
            $files = app(TrailGpx::class);
            $gpx = $files->preview($files->content($record->gpx_path));
        }

        $reservationConflicts = null;
        if ($resource === 'trail_closures' && $request->user()->can('viewAny', Reservation::class)) {
            $reservationConflicts = app(ReservationAdministration::class)->query($request->user())->where('hiking_trail_id', $record->hiking_trail_id)->where('status', 'confirmed')->where('starts_at', '<', $record->ends_at)->where('expected_return_at', '>', $record->starts_at)->orderBy('id')->paginate(10, ['*'], 'conflicts_page')->withQueryString();
        }

        return view('admin.trails.show', compact('resource', 'record', 'related', 'gpx', 'reservationConflicts') + ['service' => $s]);
    }

    public function store(TrailRequest $request, TrailAdministration $s)
    {
        return $this->save($request, $s);
    }

    public function update(TrailRequest $request, TrailAdministration $s)
    {
        return $this->save($request, $s);
    }

    private function save(TrailRequest $request, TrailAdministration $s)
    {
        $resource = $request->route('resource');
        $id = $request->route('record');
        $record = $s->save($request->user(), $resource, $id ? (int) $id : null, $request->validated());

        return AdminResponse::success($request, __('trails.saved'), ['id' => $record->id], 'admin.'.$resource.'.index', $id ? 200 : 201);
    }

    public function status(TrailRequest $request, TrailAdministration $s)
    {
        $record = $s->status($request->user(), (int) $request->route('record'), $request->validated('status'));

        return AdminResponse::success($request, __('trails.saved'), ['id' => $record->id, 'status' => $record->status], 'admin.trails.index');
    }
}
