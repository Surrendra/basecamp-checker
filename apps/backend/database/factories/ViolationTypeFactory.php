<?php

namespace Database\Factories;

use App\Models\ViolationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ViolationType> */
class ViolationTypeFactory extends Factory
{
    protected $model = ViolationType::class;

    public function definition(): array
    {
        return [
            'code' => 'V-'.fake()->unique()->numerify('########'),
            'name' => 'Fictional violation type',
            'description' => 'Development reference data only',
            'is_active' => true,
        ];
    }
}
