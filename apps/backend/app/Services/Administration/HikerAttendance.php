<?php

namespace App\Services\Administration;

use App\Models\Basecamp;
use App\Models\Hiker;
use App\Models\HikerCheckLog;
use App\Models\HikerEmergencyContact;
use App\Models\HikingTrail;
use App\Models\Mountain;
use App\Models\Reservation;
use App\Models\ReservationDetail;
use App\Models\ReservationStatusLog;
use App\Models\TrailClosure;
use App\Models\TrailQuota;
use App\Models\User;
use App\Services\Authorization\AccessScopeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Walk-in check-in, guest check-out requests, and staff-verified check-out. */
class HikerAttendance
{
    public const ACTIVE = ['checked_in', 'checkout_pending'];

    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private AccessScopeService $scope, private AccessManager $access, private AuditWriter $audit, private ReservationAdministration $reservations, private ReservationCapacity $capacity) {}

    /** Record a guest who arrives at the basecamp and starts now: one transaction, everyone checked in. */
    public function walkIn(User $actor, array $data): Reservation
    {
        return DB::transaction(function () use ($actor, $data) {
            $this->access->lock();
            $actor = $actor->fresh();
            Gate::forUser($actor)->authorize('walkIn', Reservation::class);
            $camp = $this->scope->basecamps($actor)->lockForUpdate()->findOrFail($data['basecamp_id']);
            $mountain = Mountain::whereKey($camp->mountain_id)->lockForUpdate()->firstOrFail();
            $trail = HikingTrail::where('basecamp_id', $camp->id)->lockForUpdate()->findOrFail($data['hiking_trail_id']);
            if ($camp->status !== 'active' || $mountain->status !== 'active' || $trail->status !== 'active') {
                ReservationInput::error('hiking_trail_id', 'inactive_parent');
            }
            $now = now('UTC')->toImmutable()->startOfSecond();
            $ends = TrailAdministration::utc($data['expected_return_at']);
            if ($ends->lte($now)) {
                ReservationInput::error('expected_return_at', 'return_after_now');
            }
            $size = (int) $data['party_size'];
            $members = $this->memberNames($data['member_names'] ?? null);
            if (count($members) > $size - 1) {
                ReservationInput::error('member_names', 'member_names_exceed');
            }
            if (TrailClosure::where('hiking_trail_id', $trail->id)->where('starts_at', '<', $ends)->where('ends_at', '>', $now)->lockForUpdate()->first()) {
                ReservationInput::error('hiking_trail_id', 'closed_window');
            }
            // Walk-ins are allowed without a configured quota, but never beyond a configured one.
            $date = $now->setTimezone(config('trails.timezone'))->format('Y-m-d');
            $quota = TrailQuota::where('hiking_trail_id', $trail->id)->where('quota_date', $date)->lockForUpdate()->first();
            if ($quota && $quota->capacity < $this->capacity->used($trail->id, $date, true) + $size) {
                ReservationInput::error('party_size', 'quota_insufficient');
            }

            $record = new Reservation(['basecamp_id' => $camp->id, 'hiking_trail_id' => $trail->id, 'type' => $size > 1 ? 'group' : 'individual', 'party_size' => $size, 'starts_at' => $now, 'expected_return_at' => $ends, 'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null]);
            $record->code = $this->code();
            $record->status = 'in_progress';
            $record->booked_by = $actor->id;
            $record->save();

            $leader = Hiker::create(['full_name' => trim($data['full_name']), 'phone' => trim($data['phone']), 'email' => filled($data['email'] ?? null) ? trim($data['email']) : null]);
            $this->audit->record($actor, 'reservation_hiker.created', $leader);
            HikerEmergencyContact::create(['hiker_id' => $leader->id, 'name' => trim($data['emergency_name']), 'relationship' => trim($data['emergency_relationship']), 'phone' => trim($data['emergency_phone']), 'is_primary' => true]);
            $hikers = [$leader];
            foreach ($members as $name) {
                $hikers[] = $member = Hiker::create(['full_name' => $name]);
                $this->audit->record($actor, 'reservation_hiker.created', $member);
            }
            $operation = count($hikers) > 1 ? (string) Str::uuid() : null;
            foreach ($hikers as $index => $hiker) {
                $detail = $record->participants()->create(['hiker_id' => $hiker->id, 'attendance_status' => 'checked_in', 'is_leader' => $index === 0, 'expected_return_at' => $ends]);
                HikerCheckLog::create(['reservation_detail_id' => $detail->id, 'event' => 'check_in', 'group_operation_id' => $operation, 'recorded_by' => $actor->id, 'occurred_at' => $now]);
                $this->audit->record($actor, 'reservation_participants.checked_in', $detail, [], ['attendance_status' => 'checked_in']);
            }
            ReservationStatusLog::create(['reservation_id' => $record->id, 'from_status' => null, 'to_status' => 'in_progress', 'changed_by' => $actor->id, 'reason' => null, 'occurred_at' => $now]);
            $this->audit->record($actor, 'reservations.walk_in', $record, [], ['status' => 'in_progress']);

            return $record->refresh();
        });
    }

    /**
     * Guest-side request from the public portal. It only marks participants as waiting;
     * staff still verify the check-out. Every failure looks the same to the caller.
     */
    public function requestCheckout(Basecamp $camp, string $code, string $phone): Reservation
    {
        return DB::transaction(function () use ($camp, $code, $phone) {
            $record = Reservation::where('basecamp_id', $camp->id)->where('code', Str::upper(trim($code)))->lockForUpdate()->first();
            $leader = $record?->participants()->where('is_leader', true)->with('hiker:id,phone')->first();
            $given = self::phoneKey($phone);
            if (! $record || $record->status !== 'in_progress' || ! $leader || $given === '' || ! hash_equals(self::phoneKey((string) $leader->hiker->phone), $given)) {
                ReservationInput::error('code', 'checkout_not_found');
            }
            $now = now('UTC')->toImmutable()->startOfSecond();
            $waiting = $record->participants()->where('attendance_status', 'checked_in')->lockForUpdate()->get();
            $operation = $waiting->count() > 1 ? (string) Str::uuid() : null;
            foreach ($waiting as $detail) {
                $detail->update(['attendance_status' => 'checkout_pending', 'self_checkout_requested_at' => $now]);
                HikerCheckLog::create(['reservation_detail_id' => $detail->id, 'event' => 'checkout_requested', 'group_operation_id' => $operation, 'recorded_by' => null, 'occurred_at' => $now]);
            }

            return $record;
        });
    }

    /**
     * Staff-verified check-out for all remaining participants or a chosen subset.
     * The reservation completes once nobody is left on the mountain.
     */
    public function checkout(User $actor, int $id, array $data): Reservation
    {
        return DB::transaction(function () use ($actor, $id, $data) {
            $this->access->lock();
            $actor = $actor->fresh();
            $record = $this->reservations->query($actor)->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('checkout', $record);
            $q = $record->participants()->whereIn('attendance_status', self::ACTIVE);
            $ids = array_values(array_unique(array_map('intval', $data['participant_ids'] ?? [])));
            if ($ids) {
                $q->whereIn('id', $ids);
            }
            $leaving = $q->orderBy('id')->lockForUpdate()->get();
            if ($leaving->isEmpty() || ($ids && $leaving->count() !== count($ids))) {
                ReservationInput::error('participant_ids', 'checkout_participants_invalid');
            }
            $now = now('UTC')->toImmutable()->startOfSecond();
            $notes = filled($data['notes'] ?? null) ? trim($data['notes']) : null;
            $operation = $leaving->count() > 1 ? (string) Str::uuid() : null;
            foreach ($leaving as $detail) {
                $from = $detail->attendance_status;
                $detail->update(['attendance_status' => 'checked_out', 'checkout_verified_by' => $actor->id, 'checkout_verified_at' => $now]);
                HikerCheckLog::create(['reservation_detail_id' => $detail->id, 'event' => 'check_out', 'group_operation_id' => $operation, 'recorded_by' => $actor->id, 'occurred_at' => $now, 'notes' => $notes]);
                $this->audit->record($actor, 'reservation_participants.checked_out', $detail, ['attendance_status' => $from], ['attendance_status' => 'checked_out']);
            }
            if (! $record->participants()->whereIn('attendance_status', self::ACTIVE)->exists()) {
                $record->status = 'completed';
                $record->save();
                ReservationStatusLog::create(['reservation_id' => $record->id, 'from_status' => 'in_progress', 'to_status' => 'completed', 'changed_by' => $actor->id, 'reason' => $notes, 'occurred_at' => $now]);
                $this->audit->record($actor, 'reservations.completed', $record, ['status' => 'in_progress'], ['status' => 'completed']);
            }

            return $record;
        });
    }

    /** Check-in and check-out times per participant, read from the append-only log. */
    public static function times(ReservationDetail $detail): array
    {
        $logs = $detail->checkLogs;

        return ['check_in' => $logs->where('event', 'check_in')->sortBy('id')->first()?->occurred_at, 'check_out' => $logs->where('event', 'check_out')->sortBy('id')->last()?->occurred_at];
    }

    /** Compare phone numbers by digits, treating +62 and a leading 0 as the same prefix. */
    public static function phoneKey(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        $digits = preg_replace('/\A(?:62|0)/', '', $digits);

        return strlen($digits) >= 6 ? $digits : '';
    }

    private function memberNames(?string $text): array
    {
        $names = [];
        foreach (preg_split('/\R/u', (string) $text) as $line) {
            $name = trim($line);
            if ($name === '') {
                continue;
            }
            if (mb_strlen($name) > 255) {
                ReservationInput::error('member_names', 'participant_name_long');
            }
            $names[] = $name;
        }

        return $names;
    }

    /** Short enough for a guest to type at check-out; the leader phone is the second factor. */
    private function code(): string
    {
        do {
            $code = 'WLK-';
            for ($i = 0; $i < 8; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, 31)];
            }
        } while (Reservation::where('code', $code)->exists());

        return $code;
    }
}
