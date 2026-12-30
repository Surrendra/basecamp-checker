<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CheckoutRequest;
use App\Http\Requests\Admin\WalkInRequest;
use App\Models\Reservation;
use App\Services\Administration\HikerAttendance;
use App\Services\Administration\ReservationAdministration;
use App\Services\Administration\TrailAdministration;
use App\Services\Authorization\AccessScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AttendanceController extends Controller
{
    public function create(Request $request, AccessScopeService $scope)
    {
        Gate::authorize('walkIn', Reservation::class);
        $camps = $scope->basecamps($request->user());
        // Staff of a single basecamp should not have to pick it for every guest.
        $camp = is_scalar(old('basecamp_id')) && old('basecamp_id') ? (clone $camps)->find(old('basecamp_id')) : null;
        $camp ??= (clone $camps)->limit(2)->get()->pipe(fn ($rows) => $rows->count() === 1 ? $rows->first() : null);
        $trail = is_scalar(old('hiking_trail_id')) && old('hiking_trail_id') ? app(TrailAdministration::class)->query($request->user(), 'trails')->find(old('hiking_trail_id')) : null;
        $return = TrailAdministration::local(now('UTC')->addDay());

        return view('admin.reservations.walk-in', compact('camp', 'trail', 'return'));
    }

    public function store(WalkInRequest $request, HikerAttendance $attendance)
    {
        $record = $attendance->walkIn($request->user(), $request->validated());
        $url = route('admin.reservations.show', $record->id);
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => __('reservations.walk_in_saved', ['code' => $record->code]), 'data' => ['id' => $record->id, 'code' => $record->code, 'url' => $url]], 201);
        }

        return redirect($url)->with('status', __('reservations.walk_in_saved', ['code' => $record->code]));
    }

    public function checkoutForm(Request $request, ReservationAdministration $s)
    {
        $record = $s->record($request->user(), (int) $request->route('record'));
        Gate::authorize('checkout', $record);
        $participants = $record->participants()->whereIn('attendance_status', HikerAttendance::ACTIVE)->with('hiker:id,full_name')->orderBy('id')->get();

        return view('admin.reservations.checkout', compact('record', 'participants') + ['fragment' => $request->header('X-Admin-Fragment') === 'form']);
    }

    public function checkout(CheckoutRequest $request, HikerAttendance $attendance)
    {
        $record = $attendance->checkout($request->user(), (int) $request->route('record'), $request->validated());
        $message = __('reservations.'.($record->status === 'completed' ? 'checkout_completed' : 'checkout_partial'));
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message, 'data' => ['id' => $record->id, 'status' => $record->status]]);
        }

        return redirect()->route('admin.reservations.show', $record->id)->with('status', $message);
    }
}
