<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\WasteInspection;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WasteInspection> */
class WasteInspectionFactory extends Factory
{
    protected $model = WasteInspection::class;

    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory(),
            'reservation_detail_id' => null,
            'stage' => 'check_in',
            'status' => 'pending',
        ];
    }
}
