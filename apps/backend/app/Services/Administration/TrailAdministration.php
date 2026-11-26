<?php

namespace App\Services\Administration;

use App\Models\HikingTrail;
use App\Models\Reservation;
use App\Models\TrailClosure;
use App\Models\TrailQuota;
use App\Models\User;
use App\Services\Authorization\AccessScopeService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TrailAdministration
{
    public const RESOURCES = ['trails', 'trail_quotas', 'trail_closures'];

    public function __construct(private AccessScopeService $scope, private AccessManager $access, private AuditWriter $audit) {}

    public function model(string $resource): string
    {
        return match ($resource) {
            'trails' => HikingTrail::class,'trail_quotas' => TrailQuota::class,'trail_closures' => TrailClosure::class,default => abort(404)
        };
    }

    public function query(User $actor, string $resource): Builder
    {
        $trails = HikingTrail::query()->whereIn('basecamp_id', $this->scope->basecamps($actor)->select('basecamps.id'));

        return $resource === 'trails' ? $trails->with('basecamp.mountain') : $this->model($resource)::query()->whereIn('hiking_trail_id', $trails->select('hiking_trails.id'))->with('hikingTrail.basecamp');
    }

    public function record(User $actor, string $resource, int $id)
    {
        return $this->query($actor, $resource)->findOrFail($id);
    }

    public static function utc(string $local): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $local, config('trails.timezone'))->utc();
    }

    public static function local($time): string
    {
        return $time->copy()->timezone(config('trails.timezone'))->format('Y-m-d\TH:i');
    }

    public function save(User $actor, string $resource, ?int $id, array $data)
    {
        $uploadedPath = null;
        try {
            return DB::transaction(function () use ($actor, $resource, $id, $data, &$uploadedPath) {
                $this->access->lock();
                $actor = $actor->fresh();
                $class = $this->model($resource);
                $existing = $id ? $this->record($actor, $resource, $id) : null;
                $parent = $resource === 'trails' ? 'basecamp_id' : 'hiking_trail_id';
                if ($existing && (int) $data[$parent] !== (int) $existing->$parent) {
                    throw ValidationException::withMessages([$parent => __('trails.immutable')]);
                }
                if ($resource === 'trails') {
                    $this->scope->basecamps($actor)->lockForUpdate()->findOrFail($data[$parent]);
                } else {
                    $this->query($actor, 'trails')->lockForUpdate()->findOrFail($data[$parent]);
                }
                $record = $id ? $this->query($actor, $resource)->lockForUpdate()->findOrFail($id) : new $class;
                Gate::forUser($actor)->authorize($id ? 'update' : 'create', $id ? $record : $class);
                $fields = match ($resource) {
                    'trails' => ['basecamp_id', 'code', 'name', 'description', 'distance_km'],'trail_quotas' => ['hiking_trail_id', 'quota_date', 'capacity'],default => ['hiking_trail_id', 'starts_at', 'ends_at', 'reason']
                };
                $values = array_intersect_key($data, array_flip($fields));
                if ($resource === 'trail_quotas' && $id && $record->quota_date->format('Y-m-d') !== $data['quota_date']) {
                    throw ValidationException::withMessages(['quota_date' => __('trails.immutable')]);
                }
                if ($resource === 'trail_closures') {
                    if ($id && $record->starts_at->lte(now('UTC'))) {
                        throw ValidationException::withMessages(['starts_at' => __('trails.started')]);
                    }
                    $values['starts_at'] = self::utc($data['starts_at']);
                    $values['ends_at'] = self::utc($data['ends_at']);
                    if ($values['ends_at']->lte($values['starts_at'])) {
                        throw ValidationException::withMessages(['ends_at' => __('trails.window')]);
                    }
                    // Parent lock serializes all closure writers; locking read sees latest committed rows.
                    $overlap = TrailClosure::where('hiking_trail_id', $data[$parent])->when($id, fn ($q) => $q->whereKeyNot($id))->where('starts_at', '<', $values['ends_at'])->where('ends_at', '>', $values['starts_at'])->lockForUpdate()->first();
                    if ($overlap) {
                        throw ValidationException::withMessages(['starts_at' => __('trails.overlap')]);
                    }
                    if (! $id) {
                        $values['created_by'] = $actor->id;
                    }
                }
                if (! $id && $resource === 'trails') {
                    $values['status'] = 'active';
                }
                if ($resource === 'trail_quotas') {
                    app(ReservationCapacity::class)->guardReduction((int) $values['hiking_trail_id'], $values['quota_date'], (int) $values['capacity']);
                }
                $closureConflict = $resource === 'trail_closures' && Reservation::where('hiking_trail_id', $values['hiking_trail_id'])->where('status', 'confirmed')->where('starts_at', '<', $values['ends_at'])->where('expected_return_at', '>', $values['starts_at'])->lockForUpdate()->first();
                if ($closureConflict && ! in_array($data['acknowledge_reservation_conflicts'] ?? false, [true, 1, '1'], true)) {
                    ReservationInput::error('acknowledge_reservation_conflicts', 'closure_ack_required');
                }
                $record->fill($values);
                if ($resource === 'trails' && isset($data['gpx_file'])) {
                    $uploadedPath = app(TrailGpx::class)->upload($data['gpx_file']);
                    $record->gpx_path = $uploadedPath;
                }
                $changed = $record->isDirty();
                $record->save();
                if ($changed) {
                    $this->audit->record($actor, $resource.($id ? '.updated' : '.created'), $record);
                }

                if ($closureConflict) {
                    $this->audit->record($actor, 'trail_closures.conflicts_acknowledged', $record);
                }

                return $record;
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($uploadedPath) {
                Storage::disk('local')->delete($uploadedPath);
            }
            $field = $resource === 'trails' ? 'code' : 'quota_date';
            if (in_array($resource, ['trails', 'trail_quotas'], true)) {
                throw ValidationException::withMessages([$field => __('validation.unique', ['attribute' => __('trails.'.$field)])]);
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($uploadedPath) {
                Storage::disk('local')->delete($uploadedPath);
            }
            throw $e;
        }
    }

    public function status(User $actor, int $id, string $status)
    {
        if (! in_array($status, ['active', 'inactive'], true)) {
            throw ValidationException::withMessages(['status' => __('validation.in', ['attribute' => __('common.status')])]);
        }

        return DB::transaction(function () use ($actor, $id, $status) {
            $this->access->lock();
            $actor = $actor->fresh();
            $record = $this->query($actor, 'trails')->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize($status === 'inactive' ? 'deactivate' : 'update', $record);
            if ($record->status !== $status) {
                $old = $record->status;
                $record->update(['status' => $status]);
                $this->audit->record($actor, 'trails.status_changed', $record, ['status' => $old], ['status' => $status]);
            }

            return $record;
        });
    }

    public function filter(Builder $query, string $resource, array $filters, ?string $search = null): void
    {
        if ($resource === 'trails') {
            if ($search) {
                $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%'));
            }
            if (! empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }
            if (! empty($filters['basecamp_id'])) {
                $query->where('basecamp_id', $filters['basecamp_id']);
            }
            if (! empty($filters['mountain_id'])) {
                $query->whereHas('basecamp', fn ($q) => $q->where('mountain_id', $filters['mountain_id']));
            }
        } else {
            if ($search) {
                $query->whereHas('hikingTrail', fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%'));
            }
            if (! empty($filters['hiking_trail_id'])) {
                $query->where('hiking_trail_id', $filters['hiking_trail_id']);
            }
            if (! empty($filters['basecamp_id'])) {
                $query->whereHas('hikingTrail', fn ($q) => $q->where('basecamp_id', $filters['basecamp_id']));
            }
            if ($resource === 'trail_quotas') {
                foreach (['date_from' => '>=', 'date_to' => '<='] as $key => $op) {
                    if (! empty($filters[$key])) {
                        $query->where('quota_date', $op, $filters[$key]);
                    }
                }
            }
        }
    }

    public function columns(string $resource): array
    {
        return match ($resource) {
            'trails' => ['code', 'name', 'basecamp_id', 'distance_km', 'status'], 'trail_quotas' => ['hiking_trail_id', 'quota_date', 'capacity'], default => ['hiking_trail_id', 'starts_at', 'ends_at', 'reason', 'created_by']
        };
    }

    public function value($record, string $field): string
    {
        return match ($field) {
            'basecamp_id' => $record->basecamp->name,'hiking_trail_id' => $record->hikingTrail->name,'quota_date' => $record->quota_date->format('Y-m-d'),'starts_at','ends_at' => str_replace('T', ' ', self::local($record->$field)), 'created_by' => (string) ($record->created_by ?? '—'), 'status' => __('common.'.$record->status), default => (string) ($record->$field ?? '—')
        };
    }
}
