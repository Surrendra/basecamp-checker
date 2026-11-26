<?php

namespace Database\Factories;

use App\Models\Mountain;
use App\Models\User;
use App\Models\UserMountain;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UserMountain> */
class UserMountainFactory extends Factory
{
    protected $model = UserMountain::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'mountain_id' => Mountain::factory(), 'is_active' => true, 'assigned_at' => now()];
    }
}
