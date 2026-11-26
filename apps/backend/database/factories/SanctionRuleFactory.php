<?php

namespace Database\Factories;

use App\Models\SanctionRule;
use App\Models\ViolationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SanctionRule> */
class SanctionRuleFactory extends Factory
{
    protected $model = SanctionRule::class;

    public function definition(): array
    {
        return [
            'violation_type_id' => ViolationType::factory(),
            'code' => 'S-'.fake()->unique()->numerify('########'),
            'version' => 1,
            'name' => 'Fictional staff-reviewed warning',
            'description' => 'Requires verified violation and authorized staff approval.',
            'terms' => ['type' => 'warning'],
            'effective_from' => now()->subDay(),
        ];
    }
}
