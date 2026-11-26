<?php

namespace Database\Factories;

use App\Models\Hiker;
use App\Models\Reservation;
use App\Models\ReservationDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReservationDetail> */
class ReservationDetailFactory extends Factory
{
    protected $model = ReservationDetail::class;

    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory(),
            'hiker_id' => Hiker::factory(),
            'attendance_status' => 'registered',
            'is_leader' => false,
        ];
    }
}
