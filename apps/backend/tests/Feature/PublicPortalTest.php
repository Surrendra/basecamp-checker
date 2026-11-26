<?php

namespace Tests\Feature;

use App\Models\Basecamp;
use App\Models\BasecampRegulation;
use App\Models\HikingTrail;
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
}
