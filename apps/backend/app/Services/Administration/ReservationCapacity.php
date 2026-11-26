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

        return $lock ? $q->select('reservation_details.id')->lockForUpdate()->get()->count() : $q->count();
    }

    public function guardReduction(int $trailId, string $date, int $capacity): void
    {
        if ($capacity < $this->used($trailId, $date, true)) {
            ReservationInput::error('capacity', 'capacity_below_used');
        }
    }
}
