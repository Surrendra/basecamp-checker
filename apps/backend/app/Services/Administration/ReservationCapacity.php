<?php

namespace App\Services\Administration;

use App\Models\ReservationDetail;
use Carbon\CarbonImmutable;

class ReservationCapacity
{
    public const ALLOCATED = ['confirmed', 'in_progress', 'completed'];

    public function used(int $trailId, string $date, bool $lock = false): int
    {
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $date, config('trails.timezone'))->utc();
        $end = $start->setTimezone(config('trails.timezone'))->addDay()->utc();
        $q = ReservationDetail::query()->join('reservations', 'reservations.id', '=', 'reservation_details.reservation_id')->where('reservations.hiking_trail_id', $trailId)->whereIn('reservations.status', self::ALLOCATED)->where('reservations.starts_at', '>=', $start)->where('reservations.starts_at', '<', $end);
        $rows = ($lock ? $q->lockForUpdate() : $q)->get(['reservation_details.id', 'reservation_details.reservation_id', 'reservations.party_size']);

        // A walk-in may declare more people than it has participant rows; allocate the larger number.
        return $rows->groupBy('reservation_id')->sum(fn ($group) => max($group->count(), (int) $group->first()->party_size));
    }

    public function guardReduction(int $trailId, string $date, int $capacity): void
    {
        if ($capacity < $this->used($trailId, $date, true)) {
            ReservationInput::error('capacity', 'capacity_below_used');
        }
    }
}
