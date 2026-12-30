<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Hiker;
use App\Models\HikerCheckLog;
use App\Models\HikingTrail;
use App\Models\Permission;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\TrailClosure;
use App\Models\TrailQuota;
use App\Models\User;
use App\Models\UserBasecamp;
use App\Services\Administration\AuditWriter;
use App\Services\Administration\HikerAttendance;
use App\Services\Administration\ReservationCapacity;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HikerAttendanceTest extends TestCase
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
        return $extra + ['basecamp_id' => $trail->basecamp_id, 'hiking_trail_id' => $trail->id, 'full_name' => 'Fictional Leader', 'phone' => '0812-0000-1111', 'party_size' => 1,
            'emergency_name' => 'Fictional Relative', 'emergency_relationship' => 'Sibling', 'emergency_phone' => '081200002222',
            'expected_return_at' => now(config('trails.timezone'))->addDay()->format('Y-m-d\TH:i'), 'notes' => 'Walk-in'];
    }

    private function walkIn(HikingTrail $trail, array $extra = []): Reservation
    {
        $response = $this->postJson('/admin/check-ins', $this->data($trail, $extra))->assertCreated();

        return Reservation::findOrFail($response->json('data.id'));
    }

    private function selfCheckout(Reservation $record, array $data)
    {
        return $this->withHeaders(['X-Basecamp-Host' => $record->basecamp->subdomain.'.basecamp.test'])->postJson('/api/public/checkout', $data);
    }

    public function test_walk_in_checks_in_immediately_with_contacts_and_automatic_time(): void
    {
        $actor = $this->actor();
        $t = HikingTrail::factory()->create();
        $before = now('UTC')->subSeconds(2);
        $r = $this->walkIn($t, ['email' => 'leader@example.test']);
        $this->assertSame(['in_progress', 'individual', 1, $actor->id], [$r->status, $r->type, $r->party_size, $r->booked_by]);
        $this->assertMatchesRegularExpression('/\AWLK-[A-HJ-NP-Z2-9]{8}\z/', $r->code);
        $this->assertTrue($r->starts_at->between($before, now('UTC')->addSeconds(2)));
        $detail = $r->participants()->sole();
        $this->assertSame(['checked_in', true], [$detail->attendance_status, $detail->is_leader]);
        $this->assertSame(['Fictional Leader', '0812-0000-1111', 'leader@example.test'], [$detail->hiker->full_name, $detail->hiker->phone, $detail->hiker->email]);
        $contact = $detail->hiker->emergencyContacts()->sole();
        $this->assertSame(['Fictional Relative', 'Sibling', '081200002222', true], [$contact->name, $contact->relationship, $contact->phone, $contact->is_primary]);
        $log = $detail->checkLogs()->sole();
        $this->assertSame(['check_in', $actor->id], [$log->event, $log->recorded_by]);
        $this->assertTrue($log->occurred_at->equalTo($r->starts_at));
        $this->assertSame('in_progress', $r->statusLogs()->sole()->to_status);
        $this->assertTrue(AuditLog::where('action', 'reservations.walk_in')->where('subject_id', $r->id)->exists());
        $this->get('/admin/reservations/'.$r->id)->assertOk()->assertSee('Fictional Relative')->assertSee($r->code);
        $this->get('/admin/check-ins/create')->assertOk();
    }

    public function test_group_can_be_a_head_count_or_named_members_and_counts_toward_quota(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $today = now(config('trails.timezone'))->format('Y-m-d');
        TrailQuota::create(['hiking_trail_id' => $t->id, 'quota_date' => $today, 'capacity' => 8]);
        $count = $this->walkIn($t, ['party_size' => 5]);
        $this->assertSame(['group', 5, 1], [$count->type, $count->party_size, $count->participants()->count()]);
        $named = $this->walkIn($t, ['party_size' => 3, 'member_names' => "Member One\n\n  Member Two  "]);
        $this->assertSame(['Fictional Leader', 'Member One', 'Member Two'], $named->participants()->orderBy('id')->get()->map(fn ($p) => $p->hiker->full_name)->all());
        $this->assertSame(3, $named->participants()->where('attendance_status', 'checked_in')->count());
        $this->assertSame(1, HikerCheckLog::whereIn('reservation_detail_id', $named->participants()->pluck('id'))->distinct()->count('group_operation_id'));
        $this->assertSame(8, app(ReservationCapacity::class)->used($t->id, $today));
        $hikers = Hiker::count();
        $this->postJson('/admin/check-ins', $this->data($t))->assertUnprocessable()->assertJsonValidationErrors('party_size');
        $this->postJson('/admin/check-ins', $this->data($t, ['party_size' => 2, 'member_names' => "A\nB"]))->assertUnprocessable()->assertJsonValidationErrors('member_names');
        $this->assertSame($hikers, Hiker::count());
    }

    public function test_walk_in_rejects_invalid_input_inactive_or_closed_trails_and_forged_fields(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $other = HikingTrail::factory()->create();
        foreach ([['phone' => ''], ['phone' => 'abc'], ['emergency_name' => ''], ['emergency_phone' => ''], ['party_size' => 0], ['party_size' => 201], ['email' => 'nope'], ['status' => 'completed'], ['starts_at' => '2020-01-01T00:00'], ['code' => 'X']] as $bad) {
            $this->postJson('/admin/check-ins', $this->data($t, $bad))->assertUnprocessable();
        }
        $this->postJson('/admin/check-ins', $this->data($t, ['expected_return_at' => now(config('trails.timezone'))->subHour()->format('Y-m-d\TH:i')]))->assertUnprocessable()->assertJsonValidationErrors('expected_return_at');
        $this->postJson('/admin/check-ins', $this->data($t, ['hiking_trail_id' => $other->id]))->assertNotFound();
        TrailClosure::create(['hiking_trail_id' => $t->id, 'starts_at' => now('UTC')->subHour(), 'ends_at' => now('UTC')->addHour(), 'reason' => 'Test closure']);
        $this->postJson('/admin/check-ins', $this->data($t))->assertUnprocessable()->assertJsonValidationErrors('hiking_trail_id');
        $other->update(['status' => 'inactive']);
        $this->postJson('/admin/check-ins', $this->data($other))->assertUnprocessable()->assertJsonValidationErrors('hiking_trail_id');
        $this->assertSame(0, Reservation::count());
    }

    public function test_permissions_and_basecamp_scope_guard_walk_in_and_checkout(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $foreign = HikingTrail::factory()->create();
        $r = $this->walkIn($t);
        $elsewhere = $this->walkIn($foreign);
        // Seeded staff hold both permissions, but nothing is reachable without a basecamp assignment.
        $staff = $this->actor('basecamp_staff');
        $this->get('/admin/check-ins/create')->assertForbidden();
        $this->postJson('/admin/check-ins', $this->data($t))->assertForbidden();
        $this->postJson('/admin/reservations/'.$r->id.'/checkout', ['inspection_verified' => 1])->assertNotFound();
        UserBasecamp::create(['user_id' => $staff->id, 'basecamp_id' => $t->basecamp_id, 'is_active' => true]);
        $role = Role::where('name', 'basecamp_staff')->first();
        $grants = Permission::whereIn('name', ['reservations.checkin', 'reservations.checkout'])->pluck('id');
        $role->permissions()->detach($grants);
        $this->get('/admin/check-ins/create')->assertForbidden();
        $this->postJson('/admin/check-ins', $this->data($t))->assertForbidden();
        $this->postJson('/admin/reservations/'.$r->id.'/checkout', ['inspection_verified' => 1])->assertForbidden();
        $role->permissions()->attach($grants);
        $this->get('/admin/check-ins/create')->assertOk()->assertSee($t->basecamp->name);
        $this->getJson('/admin/reservation-options/trails?context=form&basecamp_id='.$t->basecamp_id)->assertOk()->assertJsonCount(1, 'results');
        $this->getJson('/admin/reservation-options/hikers?context=form')->assertForbidden();
        $this->postJson('/admin/check-ins', $this->data($t))->assertCreated();
        $this->postJson('/admin/check-ins', $this->data($foreign))->assertNotFound();
        $this->postJson('/admin/reservations/'.$elsewhere->id.'/checkout', ['inspection_verified' => 1])->assertNotFound();
        $this->postJson('/admin/reservations/'.$r->id.'/checkout', ['inspection_verified' => 1])->assertOk()->assertJsonPath('data.status', 'completed');
    }

    public function test_guest_requests_checkout_then_staff_verifies_and_completes(): void
    {
        $actor = $this->actor();
        $t = HikingTrail::factory()->create();
        $r = $this->walkIn($t, ['party_size' => 2, 'member_names' => 'Member One']);
        $other = $this->walkIn(HikingTrail::factory()->create());
        $this->selfCheckout($r, ['code' => $r->code, 'phone' => '081200009999'])->assertUnprocessable();
        $this->selfCheckout($r, ['code' => 'WLK-AAAAAAAA', 'phone' => '081200001111'])->assertUnprocessable();
        $this->selfCheckout($other, ['code' => $r->code, 'phone' => '081200001111'])->assertUnprocessable();
        $this->selfCheckout($r, ['code' => $r->code, 'phone' => '081200001111', 'basecamp_id' => $r->basecamp_id])->assertUnprocessable();
        $this->assertSame(2, $r->participants()->where('attendance_status', 'checked_in')->count());

        $this->selfCheckout($r, ['code' => ' '.strtolower($r->code).' ', 'phone' => '+62 812 0000 1111'])->assertOk()->assertJsonPath('data.status', 'checkout_pending')->assertJsonMissingPath('data.id');
        $this->assertSame(2, $r->participants()->where('attendance_status', 'checkout_pending')->whereNotNull('self_checkout_requested_at')->count());
        $this->assertSame('in_progress', $r->fresh()->status);
        $requested = HikerCheckLog::where('event', 'checkout_requested')->whereIn('reservation_detail_id', $r->participants()->pluck('id'));
        $this->assertSame([2, 0], [$requested->count(), (clone $requested)->whereNotNull('recorded_by')->count()]);
        $this->selfCheckout($r, ['code' => $r->code, 'phone' => '081200001111'])->assertOk();
        $this->assertSame(2, HikerCheckLog::where('event', 'checkout_requested')->count());

        $this->get('/admin/reservations/'.$r->id.'/checkout')->assertOk()->assertSee('Member One');
        $this->postJson('/admin/reservations/'.$r->id.'/checkout', [])->assertUnprocessable()->assertJsonValidationErrors('inspection_verified');
        $this->postJson('/admin/reservations/'.$r->id.'/checkout', ['inspection_verified' => 1, 'notes' => 'All back'])->assertOk()->assertJsonPath('data.status', 'completed');
        $this->assertSame('completed', $r->fresh()->status);
        foreach ($r->participants()->get() as $detail) {
            $this->assertSame(['checked_out', $actor->id], [$detail->attendance_status, $detail->checkout_verified_by]);
            $this->assertNotNull($detail->checkout_verified_at);
            $this->assertSame('All back', $detail->checkLogs()->where('event', 'check_out')->sole()->notes);
        }
        $this->assertSame(['in_progress', 'completed'], $r->statusLogs()->orderBy('id')->pluck('to_status')->all());
        $this->selfCheckout($r, ['code' => $r->code, 'phone' => '081200001111'])->assertUnprocessable();
        $this->postJson('/admin/reservations/'.$r->id.'/checkout', ['inspection_verified' => 1])->assertForbidden();
    }

    public function test_staff_can_check_out_manually_and_one_participant_at_a_time(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $r = $this->walkIn($t, ['party_size' => 2, 'member_names' => 'Member One']);
        $other = $this->walkIn($t);
        [$leader, $member] = $r->participants()->orderBy('id')->get()->all();
        $this->postJson('/admin/reservations/'.$r->id.'/checkout', ['inspection_verified' => 1, 'participant_ids' => [$other->participants()->sole()->id]])->assertUnprocessable();
        $this->postJson('/admin/reservations/'.$r->id.'/checkout', ['inspection_verified' => 1, 'participant_ids' => [$member->id]])->assertOk()->assertJsonPath('data.status', 'in_progress');
        $this->assertSame(['checked_in', 'checked_out'], [$leader->fresh()->attendance_status, $member->fresh()->attendance_status]);
        $this->postJson('/admin/reservations/'.$r->id.'/checkout', ['inspection_verified' => 1, 'participant_ids' => [$member->id]])->assertUnprocessable();
        $this->postJson('/admin/reservations/'.$r->id.'/checkout', ['inspection_verified' => 1])->assertOk()->assertJsonPath('data.status', 'completed');
        $this->assertSame(1, $member->checkLogs()->where('event', 'check_out')->count());
        $this->assertSame('in_progress', $other->fresh()->status);
    }

    public function test_audit_failure_rolls_back_the_whole_walk_in(): void
    {
        $actor = $this->actor();
        $t = HikingTrail::factory()->create();
        $calls = 0;
        $audit = \Mockery::mock(AuditWriter::class);
        $audit->shouldReceive('record')->andReturnUsing(function () use (&$calls) {
            if (++$calls === 3) {
                throw new \RuntimeException('audit failure');
            }
        });
        $this->app->instance(AuditWriter::class, $audit);
        try {
            app(HikerAttendance::class)->walkIn($actor, $this->data($t, ['party_size' => 2, 'member_names' => 'Member One']));
            $this->fail('Expected the audit failure to abort the walk-in.');
        } catch (\RuntimeException $e) {
            $this->assertSame('audit failure', $e->getMessage());
        }
        $this->assertSame([0, 0, 0], [Reservation::count(), Hiker::count(), HikerCheckLog::count()]);
    }

    public function test_phone_comparison_ignores_formatting_and_country_prefix(): void
    {
        $this->assertSame(HikerAttendance::phoneKey('+62 812-0000-1111'), HikerAttendance::phoneKey('081200001111'));
        $this->assertNotSame(HikerAttendance::phoneKey('081200001111'), HikerAttendance::phoneKey('081200001112'));
        $this->assertSame('', HikerAttendance::phoneKey('12'));
    }
}
