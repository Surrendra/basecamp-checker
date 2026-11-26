<?php

namespace Database\Factories;

use App\Models\HikingTrail;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Reservation> */
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    public function definition(): array
    {
        return [
            'hiking_trail_id' => HikingTrail::factory(),
            'basecamp_id' => fn (array $a) => HikingTrail::findOrFail($a['hiking_trail_id'])->basecamp_id,
            'code' => 'TEST-'.(string) Str::ulid(),
            'type' => 'individual',
            'status' => 'draft',
            'starts_at' => now()->addDay(),
            'expected_return_at' => now()->addDays(2),
        ];
    }
}
