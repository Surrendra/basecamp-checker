<?php

namespace Database\Factories;

use App\Models\InspectionItemRecord;
use App\Models\WasteInspection;
use App\Models\WasteInspectionDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WasteInspectionDetail> */
class WasteInspectionDetailFactory extends Factory
{
    protected $model = WasteInspectionDetail::class;

    public function definition(): array
    {
        return [
            'waste_inspection_id' => WasteInspection::factory(),
            'reservation_id' => fn (array $a) => WasteInspection::findOrFail($a['waste_inspection_id'])->reservation_id,
            'inspection_item_record_id' => fn (array $a) => InspectionItemRecord::factory()->create(['reservation_id' => $a['reservation_id']])->id,
            'quantity' => '2.000',
        ];
    }
}
