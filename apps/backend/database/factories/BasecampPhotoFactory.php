<?php

namespace Database\Factories;

use App\Models\Basecamp;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BasecampPhotoFactory extends Factory
{
    public function definition(): array
    {
        return ['basecamp_id' => Basecamp::factory(), 'path' => fn (array $attributes) => 'basecamp-gallery/'.$attributes['basecamp_id'].'/'.Str::uuid().'.jpg', 'caption' => 'Test gallery photo', 'sort_order' => 0, 'width' => 800, 'height' => 600];
    }
}
