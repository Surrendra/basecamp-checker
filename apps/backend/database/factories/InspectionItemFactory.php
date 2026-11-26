<?php

namespace Database\Factories;

use App\Models\Basecamp;
use App\Models\InspectionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InspectionItem> */
class InspectionItemFactory extends Factory
{
    protected $model = InspectionItem::class;

    public function definition(): array
    {
        return [
            'basecamp_id' => Basecamp::factory(),
            'code' => 'ITEM-'.fake()->unique()->numerify('########'),
            'name' => 'Fictional bottle',
            'category' => 'personal_container',
            'unit' => 'piece',
            'is_active' => true,
        ];
    }
}
