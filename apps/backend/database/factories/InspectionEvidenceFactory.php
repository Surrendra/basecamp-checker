<?php

namespace Database\Factories;

use App\Models\InspectionEvidence;
use App\Models\WasteInspectionDetail;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<InspectionEvidence> */
class InspectionEvidenceFactory extends Factory
{
    protected $model = InspectionEvidence::class;

    public function definition(): array
    {
        return [
            'waste_inspection_detail_id' => WasteInspectionDetail::factory(),
            'waste_inspection_id' => fn (array $a) => WasteInspectionDetail::findOrFail($a['waste_inspection_detail_id'])->waste_inspection_id,
            'disk' => 'local',
            'path' => 'test-evidence/'.(string) Str::ulid().'.jpg',
            'mime_type' => 'image/jpeg',
        ];
    }
}
