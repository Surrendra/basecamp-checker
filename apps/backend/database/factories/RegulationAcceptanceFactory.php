<?php

namespace Database\Factories;

use App\Models\BasecampRegulation;
use App\Models\RegulationAcceptance;
use App\Models\Reservation;
use App\Models\ReservationDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RegulationAcceptance> */
class RegulationAcceptanceFactory extends Factory
{
    protected $model = RegulationAcceptance::class;

    public function definition(): array
    {
        return [
            'reservation_detail_id' => ReservationDetail::factory(),
            'reservation_id' => fn (array $a) => ReservationDetail::findOrFail($a['reservation_detail_id'])->reservation_id,
            'basecamp_id' => fn (array $a) => Reservation::findOrFail($a['reservation_id'])->basecamp_id,
            'basecamp_regulation_id' => fn (array $a) => BasecampRegulation::factory()->create(['basecamp_id' => $a['basecamp_id']])->id,
            'accepted_at' => now(),
        ];
    }
}
