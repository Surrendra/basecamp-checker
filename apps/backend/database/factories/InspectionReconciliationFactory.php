<?php

namespace Database\Factories;

use App\Models\InspectionReconciliation;
use App\Models\WasteInspectionDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InspectionReconciliation> */
class InspectionReconciliationFactory extends Factory
{
    protected $model = InspectionReconciliation::class;

    public function definition(): array
    {
        return [
            'waste_inspection_detail_id' => WasteInspectionDetail::factory(),
            'status' => 'pending',
            'discrepancy_description' => 'Fictional discrepancy for staff review',
        ];
    }
}
