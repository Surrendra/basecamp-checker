<?php

namespace Database\Factories;

use App\Models\HikerViolation;
use App\Models\ReservationDetail;
use App\Models\User;
use App\Models\ViolationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HikerViolation> */
class HikerViolationFactory extends Factory
{
    protected $model = HikerViolation::class;

    public function definition(): array
    {
        return [
            'reservation_detail_id' => ReservationDetail::factory(),
            'reservation_id' => fn (array $a) => ReservationDetail::findOrFail($a['reservation_detail_id'])->reservation_id,
            'violation_type_id' => ViolationType::factory(),
            'description' => 'Fictional report requiring staff review',
            'status' => 'pending_review',
            'reported_at' => now(),
        ];
    }

    public function verified(): static
    {
        return $this->state(fn () => ['status' => 'verified', 'verified_by' => User::factory(), 'verified_at' => now()]);
    }
}
