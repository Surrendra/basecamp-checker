<?php

namespace Tests\Feature;

use App\Models\Basecamp;
use App\Models\BasecampRegulation;
use App\Models\BasecampSetting;
use App\Models\HikingTrail;
use App\Models\Mountain;
use App\Models\Reservation;
use App\Models\ReservationDetail;
use App\Models\TrailClosure;
use App\Models\TrailQuota;
use App\Services\Administration\TrailGpx;
use Carbon\CarbonImmutable;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicPortalTest extends TestCase
{
    private bool $started = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('BASECAMP_RUN_AUTH_TESTS') !== '1') {
            $this->markTestSkipped('Opt in with the isolated transaction-only MariaDB test database.');
        }
        if (DB::connection()->getDatabaseName() !== 'basecamp_checker_phase3_test'
            || DB::selectOne('SELECT DATABASE() AS name')->name !== 'basecamp_checker_phase3_test') {
            throw new \LogicException('Isolated test database required.');
        }
        DB::beginTransaction();
        $this->started = true;
        $this->seed(AuthorizationSeeder::class);
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        if ($this->started) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    private function host(Basecamp $camp): static
    {
        return $this->withHeaders(['X-Basecamp-Host' => $camp->subdomain.'.basecamp.test']);
    }

    public function test_published_profile_has_only_active_scoped_data_and_no_personal_fields(): void
    {
        $camp = Basecamp::factory()->create();
        $own = HikingTrail::factory()->create(['basecamp_id' => $camp->id]);
        HikingTrail::factory()->create(['basecamp_id' => $camp->id, 'status' => 'inactive']);
        $foreign = HikingTrail::factory()->create();
        $json = $this->host($camp)->getJson('/api/public/basecamp')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertJsonCount(1, 'data.trails')->assertJsonPath('data.trails.0.id', $own->id)->assertJsonPath('data.online_booking_available', false)->json();
        $this->assertArrayNotHasKey('daily_capacity', $json['data']['basecamp']);
        $this->assertArrayNotHasKey('settings', $json['data']['basecamp']);
        $this->assertArrayNotHasKey('created_by', $json['data']['trails'][0]);
        $this->assertArrayNotHasKey('gpx_path', $json['data']['trails'][0]);
        $this->host($camp)->getJson('/api/public/trails/'.$foreign->id)->assertNotFound();
        $this->host($camp)->getJson('/api/public/trails/'.$foreign->id.'/availability')->assertNotFound();
    }

    public function test_unknown_reserved_foreign_and_inactive_hosts_are_not_published(): void
    {
        $camp = Basecamp::factory()->create();
        foreach (['unknown.basecamp.test', 'admin.basecamp.test', 'api.basecamp.test', 'www.basecamp.test', 'x.'.$camp->subdomain.'.basecamp.test', $camp->subdomain.'.basecamp.test.evil.test', 'https://'.$camp->subdomain.'.basecamp.test'] as $host) {
            $this->withHeaders(['X-Basecamp-Host' => $host])->getJson('/api/public/basecamp')->assertNotFound();
        }
        $this->withHeaders(['X-Basecamp-Host' => strtoupper($camp->subdomain).'.BASECAMP.TEST:3000'])->getJson('/api/public/basecamp')->assertOk();
        $camp->update(['status' => 'inactive']);
        $this->host($camp)->getJson('/api/public/basecamp')->assertNotFound();
        $camp->update(['status' => 'active']);
        $camp->mountain->update(['status' => 'inactive']);
        $this->host($camp)->getJson('/api/public/basecamp')->assertNotFound();
    }

    public function test_quota_uses_local_dates_and_preserves_missing_zero_allocation_and_closure_semantics(): void
    {
        $this->travelTo(CarbonImmutable::parse('2090-01-01 00:00:00', 'UTC'));
        $camp = Basecamp::factory()->create();
        $trail = HikingTrail::factory()->create(['basecamp_id' => $camp->id]);
        TrailQuota::create(['hiking_trail_id' => $trail->id, 'quota_date' => '2090-01-01', 'capacity' => 2]);
        TrailQuota::create(['hiking_trail_id' => $trail->id, 'quota_date' => '2090-01-02', 'capacity' => 0]);
        $r = Reservation::factory()->create(['basecamp_id' => $camp->id, 'hiking_trail_id' => $trail->id, 'status' => 'confirmed', 'starts_at' => '2089-12-31 16:15:00', 'expected_return_at' => '2090-01-02 00:00:00']);
        ReservationDetail::factory()->create(['reservation_id' => $r->id]);
        $draft = Reservation::factory()->create(['basecamp_id' => $camp->id, 'hiking_trail_id' => $trail->id, 'status' => 'draft', 'starts_at' => '2090-01-01 00:00:00', 'expected_return_at' => '2090-01-02 00:00:00']);
        ReservationDetail::factory()->create(['reservation_id' => $draft->id]);
        TrailClosure::create(['hiking_trail_id' => $trail->id, 'starts_at' => '2090-01-01 16:00:00', 'ends_at' => '2090-01-01 17:00:00', 'reason' => 'Maintenance']);
        $this->host($camp)->getJson('/api/public/trails/'.$trail->id.'/availability?from=2090-01-01&days=3')->assertOk()->assertJsonPath('data.dates.0.remaining', 1)->assertJsonPath('data.dates.0.closure_affected', false)->assertJsonPath('data.dates.1.capacity', 0)->assertJsonPath('data.dates.1.remaining', 0)->assertJsonPath('data.dates.1.closure_affected', true)->assertJsonPath('data.dates.2.configured', false)->assertJsonPath('data.dates.2.remaining', null);
        foreach (['days=32', 'days=-1', 'from=2089-01-01', 'basecamp_id='.$camp->id] as $query) {
            $this->host($camp)->getJson('/api/public/trails/'.$trail->id.'/availability?'.$query)->assertUnprocessable();
        }$this->travelBack();
    }

    public function test_effective_regulations_and_upcoming_closures_stay_scoped(): void
    {
        $camp = Basecamp::factory()->create();
        $trail = HikingTrail::factory()->create(['basecamp_id' => $camp->id]);
        $other = Basecamp::factory()->create();
        foreach ([1, 2] as $v) {
            BasecampRegulation::factory()->create(['basecamp_id' => $camp->id, 'code' => 'CURRENT', 'version' => $v, 'effective_from' => now()->subDay(), 'effective_until' => null]);
        }
        BasecampRegulation::factory()->create(['basecamp_id' => $camp->id, 'code' => 'FUTURE', 'effective_from' => now()->addDay(), 'effective_until' => null]);
        BasecampRegulation::factory()->create(['basecamp_id' => $other->id, 'code' => 'PRIVATE-OTHER', 'effective_from' => now()->subDay(), 'effective_until' => null]);
        TrailClosure::factory()->create(['hiking_trail_id' => $trail->id]);
        $this->host($camp)->getJson('/api/public/basecamp')->assertOk()->assertJsonCount(1, 'data.regulations')->assertJsonPath('data.regulations.0.version', 2)->assertJsonCount(1, 'data.closures')->assertJsonMissingPath('data.closures.0.created_by');
    }

    public function test_gpx_returns_sanitized_geometry_not_upload_metadata_or_path(): void
    {
        Storage::fake('local');
        $camp = Basecamp::factory()->create();
        $trail = HikingTrail::factory()->create(['basecamp_id' => $camp->id]);
        $xml = '<gpx xmlns="http://www.topografix.com/GPX/1/1"><metadata><name>PRIVATE AUTHOR</name></metadata><trk><trkseg><trkpt lat="-8" lon="115"><ele>100</ele></trkpt><trkpt lat="-8.1" lon="115.1"><ele>120</ele></trkpt></trkseg></trk></gpx>';
        $path = app(TrailGpx::class)->upload(UploadedFile::fake()->createWithContent('private-name.gpx', $xml));
        $trail->gpx_path = $path;
        $trail->save();
        $this->host($camp)->getJson('/api/public/trails/'.$trail->id)->assertOk()->assertJsonPath('data.geometry.elevation.gain', 20)->assertDontSee('PRIVATE AUTHOR')->assertDontSee('private-name')->assertDontSee($path)->assertJsonPath('data.geometry.count', 2);
        Storage::disk('local')->delete($path);
        $this->host($camp)->getJson('/api/public/trails/'.$trail->id)->assertOk()->assertJsonPath('data.geometry', null);
        $trail->update(['status' => 'inactive']);
        $this->host($camp)->getJson('/api/public/trails/'.$trail->id)->assertNotFound();
    }

    public function test_forwarded_host_and_query_ids_cannot_override_selected_basecamp(): void
    {
        $camp = Basecamp::factory()->create();
        $other = Basecamp::factory()->create();
        $this->withHeaders(['X-Basecamp-Host' => $camp->subdomain.'.basecamp.test', 'X-Forwarded-Host' => $other->subdomain.'.basecamp.test'])->getJson('/api/public/basecamp?basecamp_id='.$other->id)->assertOk()->assertJsonPath('data.basecamp.subdomain', $camp->subdomain);
        $this->host($camp)->postJson('/api/public/basecamp', [])->assertMethodNotAllowed();
        $this->host($camp)->getJson('/api/public/hikers')->assertNotFound();
    }

    public function test_directory_publishes_active_mountains_basecamps_and_trails_on_base_domain_only(): void
    {
        $activeMountain = Mountain::factory()->create([
            'code' => 'DIR-MNT-ACTIVE',
            'name' => 'AA Directory Active Mountain',
            'elevation_meters' => '2500.00',
            'status' => 'active',
        ]);
        $inactiveMountain = Mountain::factory()->create([
            'code' => 'DIR-MNT-INACTIVE',
            'name' => 'AA Directory Inactive Mountain',
            'status' => 'inactive',
        ]);

        $activeCamp = Basecamp::factory()->create([
            'mountain_id' => $activeMountain->id,
            'code' => 'DIR-CAMP-ACTIVE',
            'name' => 'Active Camp Internal',
            'subdomain' => 'dir-active-camp',
            'address' => 'Jl. Pendakian No. 1',
            'contact_phone' => '+628123456789',
            'latitude' => '-8.2420000',
            'longitude' => '115.3750000',
            'daily_capacity' => 99,
            'status' => 'active',
        ]);
        BasecampSetting::create([
            'basecamp_id' => $activeCamp->id,
            'public_name' => 'Active Camp Public',
            'primary_color' => '#1e5245',
            'public_description' => 'Official directory description.',
            'reservations_enabled' => false,
        ]);
        Basecamp::factory()->create([
            'mountain_id' => $activeMountain->id,
            'code' => 'DIR-CAMP-INACTIVE',
            'status' => 'inactive',
        ]);
        Basecamp::factory()->create([
            'mountain_id' => $inactiveMountain->id,
            'code' => 'DIR-CAMP-HIDDEN',
            'status' => 'active',
        ]);

        $activeTrail = HikingTrail::factory()->create([
            'basecamp_id' => $activeCamp->id,
            'code' => 'DIR-TRL-1',
            'name' => 'Main Summit Route',
            'distance_km' => '7.500',
            'status' => 'active',
        ]);
        $activeTrail->gpx_path = 'trails/example.gpx';
        $activeTrail->save();

        HikingTrail::factory()->create([
            'basecamp_id' => $activeCamp->id,
            'code' => 'DIR-TRL-INACTIVE',
            'status' => 'inactive',
        ]);

        BasecampRegulation::factory()->create([
            'basecamp_id' => $activeCamp->id,
            'code' => 'REG-1',
            'version' => 1,
            'effective_from' => now()->subDay(),
            'effective_until' => null,
        ]);
        BasecampRegulation::factory()->create([
            'basecamp_id' => $activeCamp->id,
            'code' => 'REG-1',
            'version' => 2,
            'effective_from' => now()->subHour(),
            'effective_until' => null,
        ]);
        TrailClosure::create([
            'hiking_trail_id' => $activeTrail->id,
            'starts_at' => now('UTC')->subHour(),
            'ends_at' => now('UTC')->addDay(),
            'reason' => 'Weather watch',
        ]);

        foreach (['dir-active-camp.basecamp.test', 'admin.basecamp.test', 'api.basecamp.test', 'evil.test'] as $host) {
            $this->withHeaders(['X-Basecamp-Host' => $host])->getJson('/api/public/directory')->assertNotFound();
        }
        $this->withHeaders(['X-Basecamp-Host' => 'basecamp.test'])->postJson('/api/public/directory', [])->assertMethodNotAllowed();

        $this->withHeaders(['X-Basecamp-Host' => 'www.basecamp.test'])->getJson('/api/public/directory')->assertOk();
        $json = $this->withHeaders(['X-Basecamp-Host' => 'basecamp.test'])
            ->getJson('/api/public/directory')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('data.online_booking_available', false)
            ->json();

        $mountains = collect($json['data']['mountains']);
        $this->assertFalse($mountains->contains('code', 'DIR-MNT-INACTIVE'));

        $foundMountain = $mountains->firstWhere('code', 'DIR-MNT-ACTIVE');
        $this->assertNotNull($foundMountain);
        $this->assertSame(1, $foundMountain['basecamps_count']);
        $this->assertSame(1, $foundMountain['trails_count']);

        $campData = $foundMountain['basecamps'][0];
        $this->assertSame('Active Camp Public', $campData['name']);
        $this->assertSame('dir-active-camp', $campData['subdomain']);
        $this->assertSame('#1e5245', $campData['primary_color']);
        $this->assertSame(1, $campData['regulations_count']);
        $this->assertSame(1, $campData['active_closures_count']);
        $this->assertArrayNotHasKey('daily_capacity', $campData);
        $this->assertArrayNotHasKey('settings', $campData);

        $trailData = $campData['trails'][0];
        $this->assertSame($activeTrail->id, $trailData['id']);
        $this->assertTrue($trailData['has_gpx']);
        $this->assertTrue($trailData['is_closed_now']);
        $this->assertSame(1, $trailData['upcoming_closures_count']);
        $this->assertArrayNotHasKey('gpx_path', $trailData);
        $this->assertArrayNotHasKey('created_by', $trailData);
    }
}
