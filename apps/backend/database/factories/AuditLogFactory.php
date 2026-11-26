<?php

namespace Database\Factories;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AuditLog> */
class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    public function definition(): array
    {
        return [
            'actor_id' => null,
            'basecamp_id' => null,
            'action' => 'test.status_changed',
            'subject_table' => 'reservations',
            'subject_id' => null,
            'old_values' => ['status' => 'draft'],
            'new_values' => ['status' => 'confirmed'],
            'occurred_at' => now(),
        ];
    }
}
