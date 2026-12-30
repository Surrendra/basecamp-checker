<?php

namespace App\Services\Administration;

use App\Http\Requests\Admin\TableRequest;
use App\Models\Reservation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReservationTables
{
    public function __construct(private ReservationAdministration $s) {}

    public function response(TableRequest $request): array
    {
        Gate::authorize('viewAny', Reservation::class);
        $q = $this->s->query($request->user());
        $total = (clone $q)->count();
        $this->s->filter($q, $request->input('filters', []), $request->input('search.value'));
        $filtered = (clone $q)->count();
        $sorts = [0 => 'code', 2 => 'type', 3 => 'starts_at', 4 => 'participants_count', 5 => 'status'];
        foreach ($request->input('order', []) as $order) {
            if (! isset($sorts[(int) $order['column']])) {
                throw ValidationException::withMessages(['order' => __('ajax.invalid_sort')]);
            }$q->orderBy($sorts[(int) $order['column']], $order['dir']);
        }
        $rows = $q->orderBy('id')->offset($request->integer('start'))->limit($request->integer('length', 20))->get();

        return ['draw' => $request->integer('draw'), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $rows->map(fn ($record) => ['code' => $record->code, 'trail' => $record->hikingTrail->name.' · '.$record->basecamp->name, 'type' => __('reservations.'.$record->type), 'starts_at' => str_replace('T', ' ', TrailAdministration::local($record->starts_at)), 'participants_count' => $record->headcount(), 'status' => __('reservations.'.($record->checkout_pending_count ? 'checkout_pending' : $record->status)), 'active' => in_array($record->status, ['confirmed', 'in_progress', 'completed'], true), 'actions' => view('admin.reservations.actions', compact('record'))->render()])->all()];
    }
}
