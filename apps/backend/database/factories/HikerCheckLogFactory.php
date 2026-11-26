<?php

namespace Database\Factories;

use App\Models\HikerCheckLog;
use App\Models\ReservationDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HikerCheckLog> */
class HikerCheckLogFactory extends Factory
{
    protected $model = HikerCheckLog::class;

    public function definition(): array
    {
        return [
            'reservation_detail_id' => ReservationDetail::factory(),
            'event' => 'checkout_requested',
            'occurred_at' => now(),
        ];
    }
}
