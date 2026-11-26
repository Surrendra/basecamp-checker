<?php

namespace Database\Factories;

use App\Models\SharedItemAssignment;
use App\Models\SharedItemCustodyLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SharedItemCustodyLog> */
class SharedItemCustodyLogFactory extends Factory
{
    protected $model = SharedItemCustodyLog::class;

    public function definition(): array
    {
        return [
            'shared_item_assignment_id' => SharedItemAssignment::factory(),
            'reservation_id' => fn (array $a) => SharedItemAssignment::findOrFail($a['shared_item_assignment_id'])->reservation_id,
            'from_reservation_detail_id' => null,
            'to_reservation_detail_id' => fn (array $a) => SharedItemAssignment::findOrFail($a['shared_item_assignment_id'])->reservation_detail_id,
            'transferred_at' => now(),
            'reason' => 'Initial custody',
        ];
    }
}
