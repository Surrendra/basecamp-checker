<?php

namespace Database\Factories;

use App\Models\Basecamp;
use App\Models\BasecampRegulation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BasecampRegulation> */
class BasecampRegulationFactory extends Factory
{
    protected $model = BasecampRegulation::class;

    public function definition(): array
    {
        return [
            'basecamp_id' => Basecamp::factory(),
            'code' => 'RULE-'.fake()->unique()->numerify('########'),
            'version' => 1,
            'title' => 'Fictional safety regulation',
            'content' => 'Fictional regulation for development only.',
            'effective_from' => now()->subDay(),
            'is_required' => true,
        ];
    }
}
