<?php

namespace Database\Factories;

use App\Models\InspectionItem;
use App\Models\InspectionItemRecord;
use App\Models\Reservation;
use App\Models\ReservationDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InspectionItemRecord> */
class InspectionItemRecordFactory extends Factory
{
    protected $model = InspectionItemRecord::class;

    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory(),
            'basecamp_id' => fn (array $a) => Reservation::findOrFail($a['reservation_id'])->basecamp_id,
            'inspection_item_id' => fn (array $a) => InspectionItem::factory()->create(['basecamp_id' => $a['basecamp_id']])->id,
            'reservation_detail_id' => fn (array $a) => ReservationDetail::factory()->create(['reservation_id' => $a['reservation_id']])->id,
            'ownership' => 'personal',
            'unit' => fn (array $a) => InspectionItem::findOrFail($a['inspection_item_id'])->unit,
            'item_name' => fn (array $a) => InspectionItem::findOrFail($a['inspection_item_id'])->name,
            'item_category' => fn (array $a) => InspectionItem::findOrFail($a['inspection_item_id'])->category,
        ];
    }

    public function shared(): static
    {
        return $this->state(fn () => ['ownership' => 'shared', 'reservation_detail_id' => null]);
    }
}
