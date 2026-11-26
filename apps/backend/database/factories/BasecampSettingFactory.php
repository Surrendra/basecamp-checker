<?php

namespace Database\Factories;

use App\Models\Basecamp;
use App\Models\BasecampSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BasecampSetting> */
class BasecampSettingFactory extends Factory
{
    protected $model = BasecampSetting::class;

    public function definition(): array
    {
        return [
            'basecamp_id' => Basecamp::factory(),
            'public_name' => 'Fictional Camp',
            'reservations_enabled' => false,
            'branding' => ['theme' => 'forest'],
        ];
    }
}
