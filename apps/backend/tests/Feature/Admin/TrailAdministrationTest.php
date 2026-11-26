<?php

namespace Tests\Feature\Admin;

use App\Models\Basecamp;
use App\Models\HikingTrail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\TrailClosure;
use App\Models\TrailQuota;
use App\Models\User;
use App\Models\UserBasecamp;
use App\Models\UserMountain;
use App\Services\Administration\AuditWriter;
use App\Services\Administration\TrailAdministration;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TrailAdministrationTest extends TestCase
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

    private function actor(string $role = 'super_admin', array $grants = []): User
    {
        $actor = User::factory()->create(['is_active' => true]);
        $r = Role::where('name', $role)->firstOrFail();
        $r->permissions()->syncWithoutDetaching(Permission::whereIn('name', $grants)->pluck('id'));
        $actor->roles()->attach($r);
        $this->actingAs($actor)->withSession(['password_hash_web' => $actor->password]);

        return $actor;
    }

    private function data(HikingTrail $trail, array $extra = []): array
    {
        return $extra + ['hiking_trail_id' => $trail->id, 'starts_at' => '2090-01-01T08:00', 'ends_at' => '2090-01-01T10:00', 'reason' => 'Maintenance'];
    }

    public function test_trail_validation_uniqueness_immutable_parent_and_status(): void
    {
        $this->actor();
        $camp = Basecamp::factory()->create();
        $other = Basecamp::factory()->create();
        $data = ['basecamp_id' => $camp->id, 'code' => 'P5', 'name' => 'Trail', 'distance_km' => '12.345'];
        $id = $this->postJson('/admin/trails', $data)->assertCreated()->json('data.id');
        $trail = HikingTrail::where('code', 'P5')->firstOrFail();
        $this->postJson('/admin/trails', $data)->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson('/admin/trails', array_replace($data, ['basecamp_id' => $other->id]))->assertCreated();
        foreach (['-1', '1.2345', '100000'] as $distance) {
            $this->putJson('/admin/trails/'.$trail->id, array_replace($data, ['distance_km' => $distance]))->assertUnprocessable();
        }
        $this->putJson('/admin/trails/'.$trail->id, array_replace($data, ['basecamp_id' => $other->id]))->assertUnprocessable();
        $this->patchJson('/admin/trails/'.$trail->id.'/status', ['status' => 'inactive'])->assertOk();
        $this->assertSame('active', $camp->fresh()->status);
        $this->assertSame('inactive', $trail->fresh()->status);
        $this->deleteJson('/admin/trails/'.$trail->id)->assertMethodNotAllowed();
    }

    public function test_quota_zero_unique_identity_and_ranges(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $d = ['hiking_trail_id' => $t->id, 'quota_date' => '2090-01-01', 'capacity' => 0];
        $this->postJson('/admin/trail_quotas', $d)->assertCreated();
        $q = $t->quotas()->firstOrFail();
        $this->assertSame(0, $q->capacity);
        $this->postJson('/admin/trail_quotas', $d)->assertUnprocessable()->assertJsonValidationErrors('quota_date');
        $this->putJson('/admin/trail_quotas/'.$q->id, array_replace($d, ['quota_date' => '2090-01-02']))->assertUnprocessable();
        $this->putJson('/admin/trail_quotas/'.$q->id, array_replace($d, ['hiking_trail_id' => HikingTrail::factory()->create()->id]))->assertUnprocessable();
        foreach ([-1, 1.5, 4294967296] as $capacity) {
            $this->putJson('/admin/trail_quotas/'.$q->id, array_replace($d, ['capacity' => $capacity]))->assertUnprocessable();
        }
        $this->putJson('/admin/trail_quotas/'.$q->id, array_replace($d, ['capacity' => 4294967295]))->assertOk();
    }

    public function test_closure_timezone_overlap_adjacency_creator_and_started_edit(): void
    {
        $actor = $this->actor();
        $t = HikingTrail::factory()->create();
        $d = $this->data($t);
        $this->postJson('/admin/trail_closures', $d + ['created_by' => 999])->assertUnprocessable();
        $this->postJson('/admin/trail_closures', $d)->assertCreated();
        $c = $t->closures()->firstOrFail();
        $this->assertSame($actor->id, $c->created_by);
        $this->assertSame('2090-01-01 00:00:00', $c->starts_at->format('Y-m-d H:i:s'));
        foreach ([['08:00', '10:00'], ['07:00', '09:00'], ['09:00', '11:00'], ['07:00', '11:00'], ['08:30', '09:00']] as [$a,$b]) {
            $this->postJson('/admin/trail_closures', $this->data($t, ['starts_at' => '2090-01-01T'.$a, 'ends_at' => '2090-01-01T'.$b]))->assertUnprocessable();
        }
        $this->postJson('/admin/trail_closures', $this->data($t, ['starts_at' => '2090-01-01T10:00', 'ends_at' => '2090-01-01T11:00']))->assertCreated();
        $this->putJson('/admin/trail_closures/'.$c->id, $d)->assertOk();
        $this->putJson('/admin/trail_closures/'.$c->id, array_replace($d, ['hiking_trail_id' => HikingTrail::factory()->create()->id]))->assertUnprocessable();
        $this->travelTo($c->starts_at);
        $this->putJson('/admin/trail_closures/'.$c->id, $d)->assertUnprocessable();
        $this->travelBack();
        $this->assertSame('active', $t->fresh()->status);
    }

    public function test_closure_window_and_reason_validation(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        foreach ([['reason' => ''], ['ends_at' => '2090-01-01T08:00'], ['ends_at' => '2089-01-01T08:00'], ['starts_at' => '2090-01-01T08:00Z']] as $extra) {
            $this->postJson('/admin/trail_closures', $this->data($t, $extra))->assertUnprocessable();
        }
    }

    public function test_scoped_reads_ajax_options_and_writes_reject_foreign_ids(): void
    {
        $grants = [];
        foreach (['trails', 'trail_quotas', 'trail_closures'] as $r) {
            foreach (['view', 'create', 'update'] as $a) {
                $grants[] = $r.'.'.$a;
            }
        }
        $actor = $this->actor('basecamp_admin', $grants);
        $own = HikingTrail::factory()->create();
        $foreign = HikingTrail::factory()->create();
        UserBasecamp::create(['user_id' => $actor->id, 'basecamp_id' => $own->basecamp_id, 'is_active' => true]);
        $records = ['trails' => [$own, $foreign], 'trail_quotas' => [TrailQuota::factory()->create(['hiking_trail_id' => $own->id]), TrailQuota::factory()->create(['hiking_trail_id' => $foreign->id])], 'trail_closures' => [TrailClosure::factory()->create(['hiking_trail_id' => $own->id]), TrailClosure::factory()->create(['hiking_trail_id' => $foreign->id])]];
        foreach ($records as $r => [$a,$f]) {
            $this->get('/admin/'.$r)->assertOk()->assertViewHas('records', fn ($rows) => $rows->total() === 1);
            $this->get('/admin/'.$r.'/'.$a->id)->assertOk();
            $this->get('/admin/'.$r.'/'.$f->id)->assertNotFound();
            $this->get('/admin/'.$r.'/'.$f->id.'/edit')->assertNotFound();
            $this->getJson('/admin/data/'.$r)->assertOk()->assertJsonPath('recordsTotal', 1);
            $this->getJson('/admin/data/'.$r.'?filters[basecamp_id]='.$foreign->basecamp_id)->assertJsonPath('recordsFiltered', 0);
            $this->getJson('/admin/options/trails?context=trail-filter:'.$r)->assertOk()->assertJsonCount(1, 'results');
        }
        $this->postJson('/admin/trail_closures', $this->data($foreign))->assertNotFound();
        $this->getJson('/admin/options/basecamps?context=trail-parent:trails')->assertJsonCount(1, 'results');
        UserBasecamp::where('user_id', $actor->id)->update(['is_active' => false]);
        $this->getJson('/admin/data/trails')->assertJsonPath('recordsTotal', 0);
    }

    public function test_legacy_manage_grants_do_not_enable_actions(): void
    {
        $this->actor('basecamp_admin');
        foreach (['trails', 'trail_quotas', 'trail_closures'] as $r) {
            $this->get('/admin/'.$r)->assertForbidden();
            $this->get('/admin/'.$r.'/create')->assertForbidden();
            $this->getJson('/admin/data/'.$r)->assertForbidden();
            $this->getJson('/admin/options/trails?context=trail-filter:'.$r)->assertForbidden();
        }
    }

    public function test_individual_action_permissions_and_scope_inheritance(): void
    {
        $actor = $this->actor('mountain_admin', ['trails.view']);
        $t = HikingTrail::factory()->create();
        UserMountain::create(['user_id' => $actor->id, 'mountain_id' => $t->basecamp->mountain_id, 'is_active' => true]);
        $this->get('/admin/trails/'.$t->id)->assertOk();
        $this->get('/admin/trails/'.$t->id.'/edit')->assertForbidden();
        $this->get('/admin/trails/create')->assertForbidden();
        $this->patchJson('/admin/trails/'.$t->id.'/status', ['status' => 'inactive'])->assertForbidden();
    }

    public function test_audit_failure_rolls_back_all_resource_mutations(): void
    {
        $actor = $this->actor();
        $t = HikingTrail::factory()->create();
        $audit = \Mockery::mock(AuditWriter::class);
        $audit->shouldReceive('record')->andThrow(new \RuntimeException('audit failed'));
        $this->app->instance(AuditWriter::class, $audit);
        $s = app(TrailAdministration::class);
        foreach (['trail_quotas' => ['hiking_trail_id' => $t->id, 'quota_date' => '2090-01-01', 'capacity' => 0], 'trail_closures' => $this->data($t), 'trails' => ['basecamp_id' => $t->basecamp_id, 'code' => 'ROLLBACK', 'name' => 'Rollback']] as $r => $d) {
            $before = $s->model($r)::count();
            try {
                $s->save($actor, $r, null, $d);
                $this->fail('Expected audit failure');
            } catch (\RuntimeException $e) {
                $this->assertSame('audit failed', $e->getMessage());
            }$this->assertSame($before, $s->model($r)::count());
        }
    }

    public function test_bilingual_forms_details_and_safe_permission_registration(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $before = DB::table('role_permissions')->count();
        $this->artisan('basecamp:register-trail-permissions')->assertSuccessful();
        $this->artisan('basecamp:register-trail-permissions')->assertSuccessful();
        $this->assertSame($before, DB::table('role_permissions')->count());
        foreach (['id', 'en'] as $locale) {
            foreach (['trails', 'trail_quotas', 'trail_closures'] as $r) {
                $this->withSession(['locale' => $locale])->get('/admin/'.$r)->assertOk()->assertDontSee('trails.semantics');
                $this->get('/admin/'.$r.'/create')->assertOk();
            }
        }
        $this->get('/admin/trails/'.$t->id)->assertOk();
    }

    public function test_each_resource_requires_its_own_write_permission_and_nested_routes_are_absent(): void
    {
        $actor = $this->actor('basecamp_admin', ['trails.view', 'trail_quotas.view', 'trail_closures.view']);
        $trail = HikingTrail::factory()->create();
        UserBasecamp::create(['user_id' => $actor->id, 'basecamp_id' => $trail->basecamp_id, 'is_active' => true]);
        $quota = TrailQuota::factory()->create(['hiking_trail_id' => $trail->id]);
        $closure = TrailClosure::factory()->create(['hiking_trail_id' => $trail->id]);
        $rows = ['trails' => [$trail, ['basecamp_id' => $trail->basecamp_id, 'code' => 'NEW', 'name' => 'Trail']], 'trail_quotas' => [$quota, ['hiking_trail_id' => $trail->id, 'quota_date' => $quota->quota_date->format('Y-m-d'), 'capacity' => 0]], 'trail_closures' => [$closure, $this->data($trail)]];
        foreach ($rows as $resource => [$record,$data]) {
            $this->postJson('/admin/'.$resource, $data)->assertForbidden();
            $this->putJson('/admin/'.$resource.'/'.$record->id, $data)->assertForbidden();
            $this->get('/admin/'.$resource.'/'.$record->id.'/edit')->assertForbidden();
        }
        $this->get('/admin/trails/'.$trail->id.'/trail_quotas/'.$quota->id)->assertNotFound();
        $this->get('/admin/trails/'.$trail->id.'/trail_closures/'.$closure->id)->assertNotFound();
    }

    public function test_direct_service_rechecks_revoked_scope_before_writing(): void
    {
        $actor = $this->actor('basecamp_admin', ['trail_quotas.create']);
        $trail = HikingTrail::factory()->create();
        $assignment = UserBasecamp::create(['user_id' => $actor->id, 'basecamp_id' => $trail->basecamp_id, 'is_active' => true]);
        $this->get('/admin/trail_quotas/create')->assertOk();
        $assignment->update(['is_active' => false]);
        $this->expectException(ModelNotFoundException::class);
        app(TrailAdministration::class)->save($actor, 'trail_quotas', null, ['hiking_trail_id' => $trail->id, 'quota_date' => '2090-01-01', 'capacity' => 0]);
    }

    public function test_gpx_upload_replace_preview_download_scope_and_audit_rollback(): void
    {
        Storage::fake('local');
        $actor = $this->actor();
        $camp = Basecamp::factory()->create();
        $xml = '<gpx xmlns="http://www.topografix.com/GPX/1/1"><trk><trkseg><trkpt lat="-8" lon="115"><ele>100</ele></trkpt><trkpt lat="-8.1" lon="115.1"><ele>250</ele></trkpt></trkseg></trk></gpx>';
        $data = ['basecamp_id' => $camp->id, 'code' => 'GPX', 'name' => 'GPX trail'];
        $this->postJson('/admin/trails', $data + ['gpx_file' => UploadedFile::fake()->createWithContent('route.gpx', $xml)])->assertCreated();
        $trail = HikingTrail::where('code', 'GPX')->firstOrFail();
        $path = $trail->gpx_path;
        Storage::disk('local')->assertExists($path);
        $this->get('/admin/trails/'.$trail->id)->assertOk()->assertSee(__('trails.gpx_view'))->assertSee(__('trails.gpx_profile'))->assertSee('150.0');
        $this->get('/admin/trails/'.$trail->id.'/gpx')->assertOk()->assertHeader('Content-Type', 'application/gpx+xml')->assertContent($xml);
        $this->putJson('/admin/trails/'.$trail->id, $data)->assertOk();
        $this->assertSame($path, $trail->fresh()->gpx_path);
        $this->postJson('/admin/trails/'.$trail->id, $data + ['_method' => 'PUT', 'gpx_file' => UploadedFile::fake()->createWithContent('new.gpx', $xml)])->assertOk();
        $this->assertNotSame($path, $trail->fresh()->gpx_path);
        $this->putJson('/admin/trails/'.$trail->id, $data + ['gpx_path' => '../secret.gpx'])->assertUnprocessable();
        $this->actor('basecamp_admin', ['trails.view']);
        $this->get('/admin/trails/'.$trail->id.'/gpx')->assertNotFound();
        $this->actingAs($actor)->withSession(['password_hash_web' => $actor->password]);
        $before = Storage::disk('local')->allFiles();
        $path = $trail->fresh()->gpx_path;
        $audit = \Mockery::mock(AuditWriter::class);
        $audit->shouldReceive('record')->andThrow(new \RuntimeException('audit failed'));
        $this->app->instance(AuditWriter::class, $audit);
        try {
            app(TrailAdministration::class)->save($actor, 'trails', $trail->id, $data + ['gpx_file' => UploadedFile::fake()->createWithContent('rollback.gpx', $xml)]);
            $this->fail('Expected audit failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('audit failed', $e->getMessage());
        }
        $this->assertSame($path, $trail->fresh()->gpx_path);
        $this->assertSame($before, Storage::disk('local')->allFiles());
    }
}
