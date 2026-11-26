<?php

namespace App\Services\Administration;

use App\Http\Requests\Admin\TableRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TrailTables
{
    public function __construct(private TrailAdministration $trails) {}

    public function response(TableRequest $request, string $resource): array
    {
        $s = $this->trails;
        Gate::authorize('viewAny', $s->model($resource));
        $q = $s->query($request->user(), $resource);
        $total = (clone $q)->count();
        $s->filter($q, $resource, $request->input('filters', []), $request->input('search.value'));
        $filtered = (clone $q)->count();
        $columns = $s->columns($resource);
        foreach ($request->input('order', []) as $order) {
            $field = $columns[(int) $order['column']] ?? null;
            if (! $field || in_array($field, ['basecamp_id', 'hiking_trail_id', 'created_by', 'reason'])) {
                throw ValidationException::withMessages(['order' => __('ajax.invalid_sort')]);
            }
            $q->orderBy($field, $order['dir']);
        }
        $rows = $q->orderBy('id')->offset($request->integer('start'))->limit($request->integer('length', 20))->get();

        return ['draw' => $request->integer('draw'), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $rows->map(function ($record) use ($s, $resource, $columns) {
            $row = [];
            foreach ($columns as $field) {
                $row[$field] = $s->value($record, $field);
            }

            return $row + ['active' => $record->status === 'active', 'actions' => view('admin.trails.actions', compact('record', 'resource'))->render()];
        })->all()];
    }
}
