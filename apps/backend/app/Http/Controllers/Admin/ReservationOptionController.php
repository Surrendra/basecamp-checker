<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReservationOptionRequest;
use App\Services\Administration\ReservationAdministration;
use App\Services\Administration\TrailAdministration;
use App\Services\Authorization\AccessScopeService;

class ReservationOptionController extends Controller
{
    public function __invoke(ReservationOptionRequest $request, ReservationAdministration $s, AccessScopeService $scope)
    {
        $resource = $request->route('resource');
        $q = match ($resource) {
            'basecamps' => $scope->basecamps($request->user()),'trails' => app(TrailAdministration::class)->query($request->user(), 'trails'),'hikers' => $s->hikers($request->user())
        };
        if ($resource === 'trails' && $request->filled('basecamp_id')) {
            $q->where('basecamp_id', $request->integer('basecamp_id'));
        }
        if ($resource === 'hikers') {
            $q->addSelect(['hikers.phone', 'hikers.email']);
        }
        $name = $resource === 'hikers' ? 'full_name' : 'name';
        if ($request->filled('q')) {
            $q->where($name, 'like', '%'.$request->input('q').'%');
        }
        $rows = $q->orderBy($name)->orderBy('id')->simplePaginate(20);

        return response()->json(['results' => $rows->getCollection()->map(fn ($row) => ['id' => (string) $row->id, 'text' => $row->$name.' · #'.$row->id] + ($resource === 'hikers' ? ['phone' => $row->phone, 'email' => $row->email] : []))->values(), 'pagination' => ['more' => $rows->hasMorePages()]]);
    }
}
