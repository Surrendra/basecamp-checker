<?php

namespace Database\Factories;

use App\Models\Basecamp;
use App\Models\Mountain;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Basecamp> */
class BasecampFactory extends Factory
{
    protected $model = Basecamp::class;

    public function definition(): array
    {
        return [
            'mountain_id' => Mountain::factory(),
            'code' => 'BC-'.fake()->unique()->numerify('########'),
            'name' => 'Fictional Test Basecamp',
            'subdomain' => 'camp-'.strtolower((string) Str::ulid()),
            'daily_capacity' => 100,
            'status' => 'active',
        ];
    }
}
