<?php

namespace Database\Factories;

use App\Models\Basecamp;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BasecampCarouselImageFactory extends Factory
{
    public function definition(): array
    {
        return ['basecamp_id' => Basecamp::factory(), 'path' => fn (array $attributes) => 'basecamp-carousel/'.$attributes['basecamp_id'].'/'.Str::uuid().'.jpg', 'caption' => 'Test carousel image', 'is_active' => true, 'sort_order' => 0, 'width' => 800, 'height' => 600];
    }
}
