<?php

namespace Database\Factories;

use App\Models\HikingTrail;
use App\Models\TrailClosure;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrailClosure> */
class TrailClosureFactory extends Factory
{
    protected $model = TrailClosure::class;

    public function definition(): array
    {
        return [
            'hiking_trail_id' => HikingTrail::factory(),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(11),
            'reason' => 'Fictional maintenance closure',
        ];
    }
}
