<?php

namespace Tests\Feature\Database;

use App\Models\Basecamp;
use App\Models\HikingTrail;
use App\Models\InspectionItemRecord;
use App\Models\Mountain;
use App\Models\Reservation;
use App\Models\ReservationDetail;
use App\Models\SharedItemAssignment;
use App\Models\TrailQuota;
use Database\Seeders\BaliMasterDataSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** No schema resets: runs only when opted in, inside a rolled-back transaction. */
class MariaDbIntegrityTest extends TestCase
{
    private bool $transactionStarted = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('BASECAMP_RUN_DB_TESTS') !== '1') {
            $this->markTestSkipped('Set BASECAMP_RUN_DB_TESTS=1 after reviewing the configured MariaDB and applying migrations.');
        }
        // Opted-in connection failures must fail, rather than appear as successful skips.
        $this->assertSame('mariadb', DB::connection()->getDriverName());
        DB::connection()->getPdo();
        $this->assertTrue(Schema::hasTable('audit_logs'), 'Apply the reviewed migrations before running integration tests.');
        DB::beginTransaction();
        $this->transactionStarted = true;
    }

    protected function tearDown(): void
    {
        try {
            if ($this->transactionStarted) {
                DB::rollBack();
            }
        } finally {
            parent::tearDown();
        }
    }

    public function test_seeders_are_repeatable_without_duplicate_rows(): void
    {
        $tables = ['roles', 'permissions', 'role_permissions', 'mountains', 'basecamps', 'basecamp_settings', 'hiking_trails', 'inspection_items', 'violation_types'];
        $this->seed(DatabaseSeeder::class);
        $counts = collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()]);
        $this->seed(DatabaseSeeder::class);
        foreach ($counts as $table => $count) {
            $this->assertSame($count, DB::table($table)->count(), $table);
        }
        $this->assertSame(5, DB::table('roles')->whereIn('name', ['super_admin', 'mountain_admin', 'basecamp_admin', 'basecamp_staff', 'hiker'])->count());
    }

    public function test_bali_reference_seeder_preserves_edits_and_existing_relations(): void
    {
        $this->seed(BaliMasterDataSeeder::class);
        $mountain = Mountain::where('code', 'BALI-AGUNG')->firstOrFail();
        $camp = Basecamp::where('code', 'BALI-AGUNG-PENGUBENGAN')->firstOrFail();
        $this->assertSame($mountain->id, $camp->mountain_id);
        $this->assertSame(3, Mountain::whereIn('code', ['BALI-AGUNG', 'BALI-BATUR', 'BALI-ABANG'])->count());
        $this->assertSame(5, Basecamp::where('code', 'like', 'BALI-%')->count());
        $this->assertNull($camp->latitude);
        $this->assertNull($camp->longitude);
        $this->assertNull($camp->contact_phone);
        $this->assertSame(0, $camp->daily_capacity);
        $camp->update(['name' => 'Administrator edited name', 'daily_capacity' => 25, 'status' => 'inactive']);
        $mountain->update(['description' => 'Administrator edited description']);
        $this->seed(BaliMasterDataSeeder::class);
        $this->assertSame('Administrator edited name', $camp->fresh()->name);
        $this->assertSame(25, $camp->fresh()->daily_capacity);
        $this->assertSame('inactive', $camp->fresh()->status);
        $this->assertSame('Administrator edited description', $mountain->fresh()->description);
    }

    public function test_bali_reference_seeder_does_not_reparent_colliding_codes(): void
    {
        $camp = Basecamp::factory()->create(['code' => 'BALI-AGUNG-PENGUBENGAN']);
        $parent = $camp->mountain_id;
        try {
            $this->seed(BaliMasterDataSeeder::class);
            $this->fail('Conflicting ownership must stop the seeder.');
        } catch (\LogicException) {
            $this->assertSame($parent, $camp->fresh()->mountain_id);
            $this->assertDatabaseMissing('mountains', ['code' => 'BALI-AGUNG']);
        }
    }

    public function test_bali_trails_are_scoped_repeatable_and_do_not_invent_operational_data(): void
    {
        $this->seed(BaliMasterDataSeeder::class);
        $camps = Basecamp::where('code', 'like', 'BALI-%')->get();
        $this->assertCount(5, $camps);
        foreach ($camps as $camp) {
            $trail = HikingTrail::where('basecamp_id', $camp->id)->sole();
            $this->assertNull($trail->distance_km);
            $this->assertNull($trail->gpx_path);
            $this->assertSame(0, $trail->quotas()->count());
            $this->assertSame(0, $trail->closures()->count());
        }
        $trail = HikingTrail::where('basecamp_id', $camps->first()->id)->sole();
        $trail->update(['name' => 'Verified operator edit', 'status' => 'inactive']);
        $this->seed(BaliMasterDataSeeder::class);
        $this->assertSame('Verified operator edit', $trail->fresh()->name);
        $this->assertSame('inactive', $trail->fresh()->status);
        $this->assertSame(5, HikingTrail::whereIn('basecamp_id', $camps->modelKeys())->count());
    }

    public function test_every_factory_creates_a_valid_entity_graph(): void
    {
        foreach (glob(app_path('Models/*.php')) as $file) {
            $class = 'App\\Models\\'.basename($file, '.php');
            $this->assertNotNull($class::factory()->create()->getKey(), $class);
        }
    }

    public function test_duplicate_basecamp_subdomain_is_rejected(): void
    {
        $camp = Basecamp::factory()->create();
        $this->expectException(QueryException::class);
        Basecamp::factory()->create(['subdomain' => $camp->subdomain]);
    }

    public function test_reserved_subdomain_is_rejected_by_database(): void
    {
        $this->expectException(QueryException::class);
        Basecamp::factory()->create(['subdomain' => 'mail']);
    }

    public function test_reservation_cannot_use_another_basecamps_trail(): void
    {
        $trail = HikingTrail::factory()->create();
        $camp = Basecamp::factory()->create();
        $this->expectException(QueryException::class);
        Reservation::factory()->create(['basecamp_id' => $camp->id, 'hiking_trail_id' => $trail->id]);
    }

    public function test_duplicate_reservation_participant_is_rejected(): void
    {
        $participant = ReservationDetail::factory()->create();
        $this->expectException(QueryException::class);
        ReservationDetail::factory()->create(['reservation_id' => $participant->reservation_id, 'hiker_id' => $participant->hiker_id]);
    }

    public function test_duplicate_trail_quota_is_rejected(): void
    {
        $quota = TrailQuota::factory()->create();
        $this->expectException(QueryException::class);
        TrailQuota::factory()->create(['hiking_trail_id' => $quota->hiking_trail_id, 'quota_date' => $quota->quota_date]);
    }

    public function test_shared_custodian_must_belong_to_the_same_reservation(): void
    {
        $record = InspectionItemRecord::factory()->shared()->create();
        $outsider = ReservationDetail::factory()->create();
        $this->expectException(QueryException::class);
        SharedItemAssignment::factory()->create(['inspection_item_record_id' => $record->id, 'reservation_id' => $record->reservation_id, 'reservation_detail_id' => $outsider->id]);
    }

    public function test_personal_item_requires_a_participant_owner(): void
    {
        $this->expectException(QueryException::class);
        InspectionItemRecord::factory()->create(['ownership' => 'personal', 'reservation_detail_id' => null]);
    }

    public function test_referenced_mountain_cannot_be_deleted(): void
    {
        $camp = Basecamp::factory()->create();
        $this->expectException(QueryException::class);
        $camp->mountain->delete();
    }
}
