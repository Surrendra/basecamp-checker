<?php

namespace App\Services\Administration;

use App\Models\Basecamp;
use App\Models\BasecampSetting;
use App\Models\Mountain;
use App\Models\User;
use App\Services\Authorization\AccessScopeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MasterData
{
    public function __construct(private AccessScopeService $scope, private AccessManager $access, private AuditWriter $audit) {}

    public function model(string $resource): string
    {
        return match ($resource) {
            'mountains' => Mountain::class, 'basecamps' => Basecamp::class, default => abort(404)
        };
    }

    public function query(User $actor, string $resource): Builder
    {
        return $resource === 'mountains' ? $this->scope->mountains($actor) : $this->scope->basecamps($actor)->with('mountain');
    }

    public function record(User $actor, string $resource, int $id): Mountain|Basecamp
    {
        return $this->query($actor, $resource)->findOrFail($id);
    }

    public function parentMountains(User $actor): Builder
    {
        $query = $this->scope->mountains($actor);
        if (! $actor->isSuperAdmin()) {
            $query->whereIn('id', $actor->mountainAssignments()->where('is_active', true)->whereNull('revoked_at')->select('mountain_id'));
            if (! $actor->hasRole('mountain_admin')) {
                $query->whereRaw('1 = 0');
            }
        }

        return $query;
    }

    public function save(User $actor, string $resource, ?int $id, array $data): Mountain|Basecamp
    {
        try {
            return DB::transaction(function () use ($actor, $resource, $id, $data) {
                $this->access->lock();
                $actor = $actor->fresh();
                $class = $this->model($resource);
                $record = $id ? $this->query($actor, $resource)->lockForUpdate()->findOrFail($id) : new $class;
                Gate::forUser($actor)->authorize($id ? 'update' : 'create', $id ? $record : $class);
                if ($resource === 'basecamps') {
                    if ($id && (int) $data['mountain_id'] !== $record->mountain_id) {
                        throw ValidationException::withMessages(['mountain_id' => __('master.parent_immutable')]);
                    }
                    if (! $id) {
                        abort_unless($this->scope->canManageMountain($actor, (int) $data['mountain_id']), 403);
                    }
                }
                $fields = $resource === 'mountains'
                    ? ['code', 'name', 'description', 'elevation_meters']
                    : ['mountain_id', 'code', 'name', 'subdomain', 'address', 'latitude', 'longitude', 'contact_phone', 'daily_capacity'];
                $record->fill(array_intersect_key($data, array_flip($fields)));
                if (! $id) {
                    $record->status = 'active';
                }
                $changed = $record->isDirty();
                $record->save();
                $reservations = $resource === 'basecamps' && array_key_exists('reservations_enabled', $data)
                    ? $this->saveReservationSetting($record, (bool) $data['reservations_enabled']) : [];
                if ($changed || $reservations) {
                    $this->audit->record($actor, $resource.($id ? '.updated' : '.created'), $record, $reservations['old'] ?? [], ['status' => $record->status] + ($reservations['new'] ?? []));
                }

                return $record;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // A concurrent writer can win after FormRequest uniqueness validation.
            $errors = [];
            foreach (['code', 'subdomain'] as $field) {
                if (isset($data[$field]) && $this->model($resource)::query()->when($id, fn ($q) => $q->whereKeyNot($id))->where($field, $data[$field])->exists()) {
                    $errors[$field] = __('validation.unique', ['attribute' => __('master.'.$field)]);
                }
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
            throw $exception;
        }
    }

    /** Returns the audited change, or an empty array when the switch already had this value. */
    private function saveReservationSetting(Basecamp $basecamp, bool $enabled): array
    {
        $settings = BasecampSetting::firstOrNew(['basecamp_id' => $basecamp->id]);
        $old = (bool) $settings->reservations_enabled;
        if ($old === $enabled) {
            return [];
        }
        $settings->reservations_enabled = $enabled;
        $settings->save();

        return ['old' => ['reservations_enabled' => $old], 'new' => ['reservations_enabled' => $enabled]];
    }

    public function status(User $actor, string $resource, int $id, string $status): Mountain|Basecamp
    {
        if (! in_array($status, ['active', 'inactive'], true)) {
            throw ValidationException::withMessages(['status' => __('validation.in', ['attribute' => __('common.status')])]);
        }

        return DB::transaction(function () use ($actor, $resource, $id, $status) {
            $this->access->lock();
            $actor = $actor->fresh();
            $record = $this->query($actor, $resource)->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize($status === 'inactive' ? 'deactivate' : 'update', $record);
            if ($record->status !== $status) {
                $old = $record->status;
                $record->update(['status' => $status]);
                $this->audit->record($actor, $resource.'.status_changed', $record, ['status' => $old], ['status' => $status]);
            }

            return $record;
        });
    }
}
