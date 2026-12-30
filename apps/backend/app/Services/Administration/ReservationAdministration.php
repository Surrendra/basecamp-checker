<?php

namespace App\Services\Administration;

use App\Models\Basecamp;
use App\Models\Hiker;
use App\Models\HikingTrail;
use App\Models\Mountain;
use App\Models\Reservation;
use App\Models\ReservationStatusLog;
use App\Models\TrailClosure;
use App\Models\TrailQuota;
use App\Models\User;
use App\Services\Authorization\AccessScopeService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ReservationAdministration
{
    public function __construct(private AccessScopeService $scope, private AccessManager $access, private AuditWriter $audit, private ReservationCapacity $capacity) {}

    public function query(User $actor): Builder
    {
        return Reservation::query()->whereIn('basecamp_id', $this->scope->basecamps($actor)->select('basecamps.id'))->with(['basecamp', 'hikingTrail'])->withCount(['participants', 'participants as checkout_pending_count' => fn ($q) => $q->where('attendance_status', 'checkout_pending')]);
    }

    public function record(User $actor, int $id): Reservation
    {
        return $this->query($actor)->findOrFail($id);
    }

    public function hikers(User $actor): Builder
    {
        $q = Hiker::query()->select(['hikers.id', 'hikers.full_name']);
        if (! $actor->isSuperAdmin()) {
            $q->whereHas('reservationDetails.reservation', fn ($r) => $r->whereIn('basecamp_id', $this->scope->basecamps($actor)->select('basecamps.id')));
        }

        return $q;
    }

    public function filter(Builder $q, array $filters, ?string $search = null): void
    {
        if ($search) {
            $q->where(fn ($searchQuery) => $searchQuery->where('code', 'like', '%'.$search.'%')->orWhereHas('participants.hiker', fn ($hiker) => $hiker->where('full_name', 'like', '%'.$search.'%')));
        }
        foreach (['basecamp_id', 'hiking_trail_id', 'status', 'type'] as $field) {
            if (! empty($filters[$field])) {
                $q->where($field, $filters[$field]);
            }
        }
        foreach (['date_from' => '>=', 'date_to' => '<'] as $field => $operator) {
            if (! empty($filters[$field])) {
                $date = CarbonImmutable::createFromFormat('!Y-m-d', $filters[$field], config('trails.timezone'));
                if ($field === 'date_to') {
                    $date = $date->addDay();
                }
                $q->where('starts_at', $operator, $date->utc());
            }
        }
    }

    private function draftSafe(Reservation $record): void
    {
        if ($record->status !== 'draft') {
            ReservationInput::error('status', 'draft_only');
        }
        $this->operationalSafe($record);
    }

    private function operationalSafe(Reservation $record): void
    {
        if ($record->participants()->where('attendance_status', '!=', 'registered')->exists()) {
            ReservationInput::error('status', 'operational_records');
        }
        foreach (['regulationAcceptances', 'inspectionItemRecords', 'wasteInspections', 'sharedItemAssignments', 'violations', 'incidentReports'] as $relation) {
            if ($record->$relation()->exists()) {
                ReservationInput::error('status', 'operational_records');
            }
        }
        if ($record->participants()->whereHas('checkLogs')->exists()) {
            ReservationInput::error('status', 'operational_records');
        }
    }

    private function log(User $actor, Reservation $record, ?string $from, string $to, ?string $reason = null): void
    {
        ReservationStatusLog::create(['reservation_id' => $record->id, 'from_status' => $from, 'to_status' => $to, 'changed_by' => $actor->id, 'reason' => $reason, 'occurred_at' => now('UTC')]);
        $this->audit->record($actor, 'reservations.'.($from === null ? 'created' : $to), $record, $from ? ['status' => $from] : [], ['status' => $to]);
    }

    public function save(User $actor, ?int $id, array $data): Reservation
    {
        return DB::transaction(function () use ($actor, $id, $data) {
            $this->access->lock();
            $actor = $actor->fresh();
            $data = ReservationInput::validate($data);
            $record = $id ? $this->query($actor)->lockForUpdate()->findOrFail($id) : new Reservation;
            Gate::forUser($actor)->authorize($id ? 'update' : 'create', $id ? $record : Reservation::class);
            if ($id) {
                $this->draftSafe($record);
                if ((int) $data['basecamp_id'] !== $record->basecamp_id) {
                    ReservationInput::error('basecamp_id', 'parent_immutable');
                }
            }
            $camp = $this->scope->basecamps($actor)->lockForUpdate()->findOrFail($data['basecamp_id']);
            $trail = HikingTrail::where('basecamp_id', $camp->id)->lockForUpdate()->findOrFail($data['hiking_trail_id']);
            $starts = TrailAdministration::utc($data['starts_at']);
            $ends = TrailAdministration::utc($data['expected_return_at']);
            if ($starts->lte(now('UTC'))) {
                ReservationInput::error('starts_at', 'future_start');
            }
            $record->fill(['basecamp_id' => $camp->id, 'hiking_trail_id' => $trail->id, 'type' => $data['type'], 'starts_at' => $starts, 'expected_return_at' => $ends, 'notes' => $data['notes'] ?? null]);
            if (! $id) {
                $record->code = 'RSV-'.Str::ulid();
                $record->status = 'draft';
                $record->booked_by = $actor->id;
            }
            $record->save();
            $keep = [];
            foreach ($data['participants'] as $index => $participant) {
                if (! empty($participant['hiker_id'])) {
                    $hiker = $this->hikers($actor)->findOrFail($participant['hiker_id']);
                } else {
                    $hiker = Hiker::create(['full_name' => trim($participant['full_name']), 'phone' => filled($participant['phone'] ?? null) ? trim($participant['phone']) : null, 'email' => filled($participant['email'] ?? null) ? trim($participant['email']) : null]);
                    $this->audit->record($actor, 'reservation_hiker.created', $hiker);
                }
                $detail = $record->participants()->firstOrNew(['hiker_id' => $hiker->id]);
                $newParticipant = ! $detail->exists;
                $detail->is_leader = $index === (int) $data['leader_index'];
                if (! $detail->exists) {
                    $detail->attendance_status = 'registered';
                }
                $changed = $detail->isDirty();
                $detail->save();
                if ($changed) {
                    $this->audit->record($actor, 'reservation_participants.'.($newParticipant ? 'created' : 'updated'), $detail);
                }
                $keep[] = $detail->id;
            }
            $record->participants()->whereNotIn('id', $keep)->get()->each(function ($row) use ($actor) {
                $this->audit->record($actor, 'reservation_participants.removed', $row);
                $row->delete();
            });
            if (! $id) {
                $this->log($actor, $record, null, 'draft');
            } else {
                $this->audit->record($actor, 'reservations.updated', $record, [], ['status' => 'draft']);
            }

            return $record->refresh();
        });
    }

    public function transition(User $actor, int $id, string $action, ?string $reason = null): Reservation
    {
        abort_unless(in_array($action, ['confirm', 'cancel'], true), 404);

        return DB::transaction(function () use ($actor, $id, $action, $reason) {
            $this->access->lock();
            $actor = $actor->fresh();
            $record = $this->query($actor)->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize($action, $record);
            if ($action === 'cancel' && (trim($reason ?? '') === '' || mb_strlen($reason) > 16000)) {
                ReservationInput::error('reason', 'reason_required');
            }
            if (($action === 'confirm' && $record->status === 'confirmed') || ($action === 'cancel' && $record->status === 'cancelled')) {
                return $record;
            }
            $camp = Basecamp::whereKey($record->basecamp_id)->lockForUpdate()->firstOrFail();
            $mountain = Mountain::whereKey($camp->mountain_id)->lockForUpdate()->firstOrFail();
            $trail = HikingTrail::where('basecamp_id', $camp->id)->lockForUpdate()->findOrFail($record->hiking_trail_id);
            if ($record->starts_at->lte(now('UTC'))) {
                ReservationInput::error('starts_at', 'already_started');
            }
            $this->operationalSafe($record);
            if ($action === 'confirm') {
                $count = $record->participants()->count();
                $leaders = $record->participants()->where('is_leader', true)->count();
                if (($record->type === 'individual' && $count !== 1) || ($record->type === 'group' && $count < 2) || $count > 200) {
                    ReservationInput::error('participants', 'participant_count');
                }
                if ($leaders !== 1) {
                    ReservationInput::error('leader_index', 'leader_required');
                }
                if ($camp->status !== 'active' || $mountain->status !== 'active' || $trail->status !== 'active') {
                    ReservationInput::error('status', 'inactive_parent');
                }
                if (TrailClosure::where('hiking_trail_id', $trail->id)->where('starts_at', '<', $record->expected_return_at)->where('ends_at', '>', $record->starts_at)->lockForUpdate()->first()) {
                    ReservationInput::error('starts_at', 'closed_window');
                }
                $date = $record->starts_at->copy()->timezone(config('trails.timezone'))->format('Y-m-d');
                $quota = TrailQuota::where('hiking_trail_id', $trail->id)->where('quota_date', $date)->lockForUpdate()->first();
                if (! $quota) {
                    ReservationInput::error('status', 'quota_unconfigured');
                }
                if ($quota->capacity < $this->capacity->used($trail->id, $date, true) + $count) {
                    ReservationInput::error('status', 'quota_insufficient');
                }
            } else {
                // Attendance remains per participant; cancellation never fakes check-in/out events.
                foreach ($record->participants()->get() as $participant) {
                    $participant->update(['attendance_status' => 'cancelled']);
                    $this->audit->record($actor, 'reservation_participants.cancelled', $participant, ['attendance_status' => 'registered'], ['attendance_status' => 'cancelled']);
                }
            }
            $from = $record->status;
            $record->status = $action === 'confirm' ? 'confirmed' : 'cancelled';
            $record->save();
            $this->log($actor, $record, $from, $record->status, $action === 'cancel' ? trim($reason) : null);

            return $record;
        });
    }
}
