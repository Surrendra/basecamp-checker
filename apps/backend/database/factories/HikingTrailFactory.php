<?php

namespace Database\Factories;

use App\Models\Basecamp;
use App\Models\HikingTrail;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HikingTrail> */
class HikingTrailFactory extends Factory
{
    protected $model = HikingTrail::class;

    public function definition(): array
    {
        return [
            'basecamp_id' => Basecamp::factory(),
            'code' => 'TR-'.fake()->unique()->numerify('########'),
            'name' => 'Fictional Ridge Trail',
            'distance_km' => 7.500,
            'status' => 'active',
        ];
    }
}
