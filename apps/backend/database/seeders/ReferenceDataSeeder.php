<?php

namespace Database\Seeders;

use App\Models\ViolationType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (['littering' => 'Littering report', 'regulation_breach' => 'Regulation breach report'] as $code => $name) {
                ViolationType::firstOrCreate(['code' => $code], [
                    'name' => $name,
                    'description' => 'A report requires staff verification before any sanction.',
                    'is_active' => true,
                ]);
            }
        });
    }
}
