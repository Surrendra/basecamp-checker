<?php

namespace App\Services\Administration;

use App\Http\Requests\Admin\TableRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MasterDataTables
{
    public function __construct(private MasterData $master) {}

    public static function filter(Builder $query, string $resource, ?string $search, ?string $status, mixed $mountainId): void
    {
        if ($search !== null && $search !== '') {
            $query->where(function ($q) use ($search, $resource) {
                $q->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%');
                if ($resource === 'basecamps') {
                    $q->orWhere('subdomain', 'like', '%'.$search.'%');
                }
            });
        }
        if ($status) {
            $query->where('status', $status);
        }
        if ($resource === 'basecamps' && $mountainId) {
            $query->where('mountain_id', $mountainId);
        }
    }

    public function response(TableRequest $request, string $resource): array
    {
        Gate::authorize('viewAny', $this->master->model($resource));
        $query = $this->master->query($request->user(), $resource);
        $total = (clone $query)->count();
        self::filter($query, $resource, $request->input('search.value'), $request->input('filters.status'), $request->input('filters.mountain_id'));
        $filtered = (clone $query)->count();
        $sorts = $resource === 'mountains' ? [0 => 'code', 1 => 'name', 2 => 'elevation_meters', 3 => 'status'] : [0 => 'code', 1 => 'name', 3 => 'subdomain', 4 => 'status'];
        foreach ($request->input('order', []) as $order) {
            if (! isset($sorts[(int) $order['column']])) {
                throw ValidationException::withMessages(['order' => __('ajax.invalid_sort')]);
            }
            $query->orderBy($sorts[(int) $order['column']], $order['dir']);
        }
        $rows = $query->orderBy('id')->offset($request->integer('start', 0))->limit($request->integer('length', 20))->get();

        return ['draw' => $request->integer('draw', 0), 'recordsTotal' => $total, 'recordsFiltered' => $filtered,
            'data' => $rows->map(fn ($record) => ['id' => $record->id, 'code' => $record->code, 'name' => $record->name,
                'elevation_meters' => $resource === 'mountains' ? $record->elevation_meters : null,
                'mountain' => $resource === 'basecamps' ? $record->mountain->name : null,
                'subdomain' => $resource === 'basecamps' ? $record->subdomain : null,
                'status' => __('common.'.$record->status), 'active' => $record->status === 'active',
                'actions' => view('admin.partials.master-actions', compact('record', 'resource'))->render()])->all()];
    }
}
