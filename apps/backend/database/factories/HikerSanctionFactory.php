<?php

namespace Database\Factories;

use App\Models\HikerSanction;
use App\Models\HikerViolation;
use App\Models\SanctionRule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HikerSanction> */
class HikerSanctionFactory extends Factory
{
    protected $model = HikerSanction::class;

    public function definition(): array
    {
        return [
            'hiker_violation_id' => HikerViolation::factory()->verified(),
            'reservation_detail_id' => fn (array $a) => HikerViolation::findOrFail($a['hiker_violation_id'])->reservation_detail_id,
            'sanction_rule_id' => fn (array $a) => SanctionRule::factory()->create(['violation_type_id' => HikerViolation::findOrFail($a['hiker_violation_id'])->violation_type_id])->id,
            'rule_snapshot' => fn (array $a) => SanctionRule::findOrFail($a['sanction_rule_id'])->only(['code', 'version', 'name', 'description', 'terms']),
            'status' => 'active',
            'issued_by' => User::factory(),
            'issued_at' => now(),
        ];
    }
}
