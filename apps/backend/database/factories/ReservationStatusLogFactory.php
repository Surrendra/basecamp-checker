<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\ReservationStatusLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReservationStatusLog> */
class ReservationStatusLogFactory extends Factory
{
    protected $model = ReservationStatusLog::class;

    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory(),
            'from_status' => null,
            'to_status' => 'draft',
            'occurred_at' => now(),
        ];
    }
}
