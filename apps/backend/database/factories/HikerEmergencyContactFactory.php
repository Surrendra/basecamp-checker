<?php

namespace Database\Factories;

use App\Models\Hiker;
use App\Models\HikerEmergencyContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HikerEmergencyContact> */
class HikerEmergencyContactFactory extends Factory
{
    protected $model = HikerEmergencyContact::class;

    public function definition(): array
    {
        return [
            'hiker_id' => Hiker::factory(),
            'name' => 'Fictional Emergency Contact',
            'relationship' => 'test contact',
            'phone' => '+0000000000',
            'is_primary' => true,
        ];
    }
}
