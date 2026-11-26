<?php

namespace Database\Factories;

use App\Models\HikingTrail;
use App\Models\TrailQuota;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrailQuota> */
class TrailQuotaFactory extends Factory
{
    protected $model = TrailQuota::class;

    public function definition(): array
    {
        return [
            'hiking_trail_id' => HikingTrail::factory(),
            'quota_date' => now()->addDay()->toDateString(),
            'capacity' => 50,
        ];
    }
}
