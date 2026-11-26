<?php

namespace Database\Factories;

use App\Models\Hiker;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Hiker> */
class HikerFactory extends Factory
{
    protected $model = Hiker::class;

    public function definition(): array
    {
        return [
            'user_id' => null,
            'full_name' => 'Fictional Hiker '.fake()->unique()->numerify('########'),
            'identity_number' => null,
        ];
    }
}
