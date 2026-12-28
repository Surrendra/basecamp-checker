<?php

namespace Database\Seeders;

use App\Models\Basecamp;
use App\Models\HikingTrail;
use App\Models\Mountain;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

/** Source provenance and application-only defaults: docs/database/bali-seed-data.md. */
class BaliMasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // if (! app()->environment(['local', 'testing'])) {
        //     throw new LogicException('Bali development reference data may only be seeded locally or during tests.');
        // }

        DB::transaction(function (): void {
            foreach ([
                ['BALI-AGUNG', 'Gunung Agung', '3014.00', 'Gunung di Kabupaten Karangasem, Bali.'],
                ['BALI-BATUR', 'Gunung Batur', '1717.00', 'Gunung di kawasan Kintamani, Kabupaten Bangli, Bali.'],
                ['BALI-ABANG', 'Gunung Abang', '2152.00', 'Gunung di kawasan Kintamani, Kabupaten Bangli, Bali.'],
            ] as [$code, $name, $elevation, $description]) {
                $mountain = Mountain::firstOrCreate(['code' => $code], [
                    'name' => $name,
                    'elevation_meters' => $elevation,
                    'description' => $description,
                    'status' => 'active',
                ]);

                foreach ($this->basecamps()[$code] as [$campCode, $campName, $subdomain, $address]) {
                    $camp = Basecamp::firstOrCreate(['code' => $campCode], [
                        'mountain_id' => $mountain->id,
                        'name' => $campName,
                        'subdomain' => $subdomain,
                        'address' => $address,
                        'latitude' => null,
                        'longitude' => null,
                        'contact_phone' => null,
                        // Unknown capacity; zero is an application placeholder, not a real quota.
                        'daily_capacity' => 0,
                        'status' => 'active',
                    ]);
                    if ($camp->mountain_id !== $mountain->id) {
                        throw new LogicException('A Bali seed code belongs to another mountain; refusing to transfer ownership.');
                    }
                    [$trailCode, $trailName] = $this->trails()[$campCode];
                    HikingTrail::firstOrCreate(['basecamp_id' => $camp->id, 'code' => $trailCode], [
                        'name' => $trailName,
                        'description' => null,
                        'distance_km' => null,
                        'status' => 'active',
                    ]);
                }
            }
        });
    }

    private function basecamps(): array
    {
        return [
            'BALI-AGUNG' => [
                ['BALI-AGUNG-PENGUBENGAN', 'Pos Pendakian Pura Pengubengan Besakih', 'agung-pengubengan', 'Kawasan Pura Pengubengan Besakih, Karangasem, Bali'],
                ['BALI-AGUNG-PASAR-AGUNG', 'Pos Pendakian Pura Pasar Agung Sebudi', 'agung-pasar-agung', 'Kawasan Pura Pasar Agung, Sebudi, Selat, Karangasem, Bali'],
            ],
            'BALI-BATUR' => [
                ['BALI-BATUR-TOYA-BUNGKAH', 'Titik Pendakian Toya Bungkah', 'batur-toya-bungkah', 'Kawasan Toya Bungkah, Kintamani, Bangli, Bali'],
                ['BALI-BATUR-PURA-JATI', 'Titik Pendakian Pura Jati', 'batur-pura-jati', 'Kawasan Pura Jati, Kintamani, Bangli, Bali'],
            ],
            'BALI-ABANG' => [
                ['BALI-ABANG-SUTER', 'Pendakian Gunung Abang', 'abang-suter', 'Jalan Raya Kintamani, Desa Suter Abang Batu Dinding, Bangli, Bali'],
            ],
        ];
    }

    private function trails(): array
    {
        return [
            'BALI-AGUNG-PENGUBENGAN' => ['AGUNG-PENGUBENGAN', 'Jalur Gunung Agung via Pengubengan Besakih'],
            'BALI-AGUNG-PASAR-AGUNG' => ['AGUNG-PASAR-AGUNG', 'Jalur Gunung Agung via Pasar Agung Sebudi'],
            'BALI-BATUR-TOYA-BUNGKAH' => ['BATUR-TOYA-BUNGKAH', 'Jalur Gunung Batur via Toya Bungkah'],
            'BALI-BATUR-PURA-JATI' => ['BATUR-PURA-JATI', 'Jalur Gunung Batur via Pura Jati'],
            'BALI-ABANG-SUTER' => ['ABANG-SUTER', 'Jalur Pendakian Gunung Abang via Suter'],
        ];
    }
}
