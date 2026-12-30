<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReservationIndexRequest;
use App\Http\Requests\Admin\ReservationRequest;
use App\Http\Requests\Admin\ReservationTransitionRequest;
use App\Models\Reservation;
use App\Models\TrailClosure;
use App\Models\TrailQuota;
use App\Services\Administration\ReservationAdministration;
use App\Services\Administration\ReservationCapacity;
use App\Services\Administration\TrailAdministration;
use App\Services\Authorization\AccessScopeService;
use App\Support\AdminResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    public function index(ReservationIndexRequest $request, ReservationAdministration $s)
    {
        $q = $s->query($request->user());
        $s->filter($q, $request->validated(), $request->input('search'));
        $options = [];
        foreach (['basecamp_id', 'hiking_trail_id'] as $key) {
            $options[$key] = null;
            if ($request->filled($key)) {
                $options[$key] = ($key === 'basecamp_id' ? app(AccessScopeService::class)->basecamps($request->user()) : app(TrailAdministration::class)->query($request->user(), 'trails'))->find($request->integer($key));
            }
        }

        return view('admin.reservations.index', ['records' => $q->orderByDesc('id')->paginate(20)->withQueryString(), 'options' => $options]);
    }

    public function create(Request $request, ReservationAdministration $s)
    {
        Gate::authorize('create', Reservation::class);

        return $this->form($request, $s);
    }

    public function edit(Request $request, ReservationAdministration $s)
    {
        $record = $s->record($request->user(), (int) $request->route('record'));
        Gate::authorize('update', $record);

        return $this->form($request, $s, $record);
    }

    private function form(Request $request, ReservationAdministration $s, ?Reservation $record = null)
    {
        $record?->load('participants.hiker:id,full_name,phone,email');
        $rows = $record ? $record->participants->map(fn ($row) => ['hiker_id' => (string) $row->hiker_id, 'full_name' => '', 'phone' => $row->hiker->phone ?? '', 'email' => $row->hiker->email ?? '', 'label' => $row->hiker->full_name.' · #'.$row->hiker_id])->all() : [['hiker_id' => '', 'full_name' => '', 'phone' => '', 'email' => '', 'label' => '']];
        $submitted = old('participants');
        if (is_array($submitted)) {
            $rows = [];
            foreach (array_slice($submitted, 0, 200) as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $hiker = ! empty($row['hiker_id']) && is_scalar($row['hiker_id']) ? $s->hikers($request->user())->addSelect(['hikers.phone', 'hikers.email'])->find($row['hiker_id']) : null;
                $rows[] = ['hiker_id' => $hiker ? (string) $hiker->id : '', 'full_name' => is_string($row['full_name'] ?? null) ? $row['full_name'] : '', 'phone' => $hiker ? ($hiker->phone ?? '') : (is_string($row['phone'] ?? null) ? $row['phone'] : ''), 'email' => $hiker ? ($hiker->email ?? '') : (is_string($row['email'] ?? null) ? $row['email'] : ''), 'label' => $hiker?->full_name ?? ''];
            }
        }
        $camp = $record?->basecamp;
        $trail = $record?->hikingTrail;
        if (! $record && is_scalar(old('basecamp_id')) && old('basecamp_id')) {
            $camp = app(AccessScopeService::class)->basecamps($request->user())->find(old('basecamp_id'));
        }
        if (! $record && is_scalar(old('hiking_trail_id')) && old('hiking_trail_id')) {
            $trail = app(TrailAdministration::class)->query($request->user(), 'trails')->find(old('hiking_trail_id'));
        }
        $leader = $record ? $record->participants->search(fn ($row) => $row->is_leader) : 0;

        return view('admin.reservations.form', compact('record', 'rows', 'camp', 'trail', 'leader'));
    }

    public function show(Request $request, ReservationAdministration $s, ReservationCapacity $capacity)
    {
        $record = $s->record($request->user(), (int) $request->route('record'));
        Gate::authorize('view', $record);
        $participants = $record->participants()->with(['hiker:id,full_name,phone,email', 'checkLogs'])->orderBy('id')->paginate(20, ['*'], 'participants_page')->withQueryString();
        $logs = $record->statusLogs()->with('changedBy')->orderByDesc('id')->paginate(20, ['*'], 'history_page')->withQueryString();
        $closures = TrailClosure::where('hiking_trail_id', $record->hiking_trail_id)->where('starts_at', '<', $record->expected_return_at)->where('ends_at', '>', $record->starts_at)->orderBy('starts_at')->paginate(10, ['*'], 'closures_page')->withQueryString();
        $date = $record->starts_at->copy()->timezone(config('trails.timezone'))->format('Y-m-d');
        $quota = TrailQuota::where('hiking_trail_id', $record->hiking_trail_id)->where('quota_date', $date)->first();
        $used = $capacity->used($record->hiking_trail_id, $date);
        $emergency = $record->participants()->where('is_leader', true)->first()?->hiker->emergencyContacts()->orderByDesc('is_primary')->orderBy('id')->first();

        return view('admin.reservations.show', compact('record', 'participants', 'logs', 'closures', 'quota', 'used', 'date', 'emergency'));
    }

    public function store(ReservationRequest $request, ReservationAdministration $s)
    {
        $record = $s->save($request->user(), null, $request->validated());

        return AdminResponse::success($request, __('reservations.saved'), ['id' => $record->id], 'admin.reservations.index', 201);
    }

    public function update(ReservationRequest $request, ReservationAdministration $s)
    {
        $record = $s->save($request->user(), (int) $request->route('record'), $request->validated());

        return AdminResponse::success($request, __('reservations.saved'), ['id' => $record->id], 'admin.reservations.index');
    }

    public function transitionForm(Request $request, ReservationAdministration $s)
    {
        $record = $s->record($request->user(), (int) $request->route('record'));
        $action = $request->route('action');
        Gate::authorize($action, $record);

        return view('admin.reservations.transition', compact('record', 'action') + ['fragment' => $request->header('X-Admin-Fragment') === 'form']);
    }

    public function transition(ReservationTransitionRequest $request, ReservationAdministration $s)
    {
        $record = $s->transition($request->user(), (int) $request->route('record'), $request->route('action'), $request->validated('reason'));

        return AdminResponse::success($request, __('reservations.saved'), ['id' => $record->id, 'status' => $record->status], 'admin.reservations.index');
    }
}
