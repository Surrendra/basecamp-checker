<?php

namespace Database\Factories;

use App\Models\Basecamp;
use App\Models\User;
use App\Models\UserBasecamp;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UserBasecamp> */
class UserBasecampFactory extends Factory
{
    protected $model = UserBasecamp::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'basecamp_id' => Basecamp::factory(),
            'assigned_by' => null,
        ];
    }
}
