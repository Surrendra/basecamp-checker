<?php

namespace Database\Factories;

use App\Models\Mountain;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Mountain> */
class MountainFactory extends Factory
{
    protected $model = Mountain::class;

    public function definition(): array
    {
        return [
            'code' => 'M-'.fake()->unique()->numerify('########'),
            'name' => 'Fictional Test Mountain',
            'elevation_meters' => 2500.00,
            'status' => 'active',
        ];
    }
}
