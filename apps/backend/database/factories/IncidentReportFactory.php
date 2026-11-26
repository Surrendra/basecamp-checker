<?php

namespace Database\Factories;

use App\Models\IncidentReport;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<IncidentReport> */
class IncidentReportFactory extends Factory
{
    protected $model = IncidentReport::class;

    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory(),
            'severity' => 'low',
            'status' => 'open',
            'description' => 'Fictional incident report',
            'reported_at' => now(),
        ];
    }
}
