<?php

namespace Database\Factories;

use App\Models\InspectionItemRecord;
use App\Models\ReservationDetail;
use App\Models\SharedItemAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SharedItemAssignment> */
class SharedItemAssignmentFactory extends Factory
{
    protected $model = SharedItemAssignment::class;

    public function definition(): array
    {
        return [
            'inspection_item_record_id' => InspectionItemRecord::factory()->shared(),
            'reservation_id' => fn (array $a) => InspectionItemRecord::findOrFail($a['inspection_item_record_id'])->reservation_id,
            'reservation_detail_id' => fn (array $a) => ReservationDetail::factory()->create(['reservation_id' => $a['reservation_id']])->id,
            'assigned_at' => now(),
            'status' => 'unresolved',
        ];
    }
}
