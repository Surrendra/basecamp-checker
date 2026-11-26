<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Basecamp;
use App\Models\Hiker;
use App\Models\HikingTrail;
use App\Models\Permission;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\TrailClosure;
use App\Models\TrailQuota;
use App\Models\User;
use App\Models\UserBasecamp;
use App\Models\UserMountain;
use App\Services\Administration\AuditWriter;
use App\Services\Administration\ReservationAdministration;
use App\Services\Administration\ReservationCapacity;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReservationAdministrationTest extends TestCase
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
        return $extra + ['basecamp_id' => $trail->basecamp_id, 'hiking_trail_id' => $trail->id, 'type' => 'individual', 'starts_at' => '2090-01-01T08:00', 'expected_return_at' => '2090-01-02T10:00', 'leader_index' => 0, 'participants' => [['full_name' => 'Fictional Hiker']], 'notes' => 'Test trip'];
    }

    private function draft(HikingTrail $trail, array $extra = []): Reservation
    {
        $response = $this->postJson('/admin/reservations', $this->data($trail, $extra))->assertCreated();

        return Reservation::findOrFail($response->json('data.id'));
    }

    private function quota(HikingTrail $trail, int $capacity = 10, string $date = '2090-01-01'): TrailQuota
    {
        return TrailQuota::create(['hiking_trail_id' => $trail->id, 'quota_date' => $date, 'capacity' => $capacity]);
    }

    private function transition(Reservation $reservation, string $action, array $data = [])
    {
        return $this->postJson('/admin/reservations/'.$reservation->id.'/'.$action, $data);
    }

    public function test_individual_creation_utc_creator_generated_identity_and_profile(): void
    {
        $actor = $this->actor();
        $t = HikingTrail::factory()->create();
        $r = $this->draft($t);
        $this->assertSame('draft', $r->status);
        $this->assertSame($actor->id, $r->booked_by);
        $this->assertStringStartsWith('RSV-', $r->code);
        $this->assertSame('2090-01-01 00:00:00', $r->starts_at->format('Y-m-d H:i:s'));
        $p = $r->participants()->firstOrFail();
        $this->assertSame('registered', $p->attendance_status);
        $this->assertTrue($p->is_leader);
        $this->assertSame('Fictional Hiker', $p->hiker->full_name);
        $this->assertSame(1, $r->statusLogs()->count());
        $this->assertSame(0, app(ReservationCapacity::class)->used($t->id, '2090-01-01'));
    }

    public function test_group_confirm_counts_all_participants_once_and_is_idempotent(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $this->quota($t, 2);
        $r = $this->draft($t, ['type' => 'group', 'participants' => [['full_name' => 'One'], ['full_name' => 'Two']], 'leader_index' => 1]);
        $this->transition($r, 'confirm')->assertOk();
        $this->assertSame(2, app(ReservationCapacity::class)->used($t->id, '2090-01-01'));
        $this->assertSame(2, $r->participants()->where('attendance_status', 'registered')->count());
        $logs = $r->statusLogs()->count();
        $this->transition($r, 'confirm')->assertOk();
        $this->assertSame($logs, $r->statusLogs()->count());
        $this->get('/admin/reservations/'.$r->id.'/edit')->assertForbidden();
        $this->putJson('/admin/reservations/'.$r->id, $this->data($t))->assertForbidden();
    }

    public function test_group_confirmation_rolls_back_when_capacity_is_insufficient(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $this->quota($t, 1);
        $r = $this->draft($t, ['type' => 'group', 'participants' => [['full_name' => 'One'], ['full_name' => 'Two']]]);
        $before = AuditLog::count();
        $this->transition($r, 'confirm')->assertUnprocessable();
        $this->assertSame('draft', $r->fresh()->status);
        $this->assertSame(1, $r->statusLogs()->count());
        $this->assertSame($before, AuditLog::count());
        $this->assertSame(0, app(ReservationCapacity::class)->used($t->id, '2090-01-01'));
    }

    public function test_competing_confirmations_cannot_over_allocate_last_seat(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $this->quota($t, 1);
        $a = $this->draft($t);
        $b = $this->draft($t);
        $this->transition($a, 'confirm')->assertOk();
        $this->transition($b, 'confirm')->assertUnprocessable();
        $this->assertSame('draft', $b->fresh()->status);
        $this->assertSame(1, app(ReservationCapacity::class)->used($t->id, '2090-01-01'));
    }

    public function test_missing_zero_and_local_departure_date_quota(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $r = $this->draft($t, ['starts_at' => '2090-01-01T00:15']);
        $this->transition($r, 'confirm')->assertUnprocessable()->assertJsonValidationErrors('status');
        $q = $this->quota($t, 0);
        $this->transition($r, 'confirm')->assertUnprocessable();
        $q->update(['capacity' => 1]);
        $this->transition($r, 'confirm')->assertOk();
        $this->assertSame('2089-12-31 16:15:00', $r->fresh()->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame(1, app(ReservationCapacity::class)->used($t->id, '2090-01-01'));
        $this->assertSame(0, app(ReservationCapacity::class)->used($t->id, '2089-12-31'));
        $this->assertSame(0, app(ReservationCapacity::class)->used($t->id, '2090-01-02'));
    }

    public function test_closure_overlap_checks_entire_trip_and_allows_touching_endpoints(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $this->quota($t);
        $r = $this->draft($t);
        $closure = TrailClosure::create(['hiking_trail_id' => $t->id, 'starts_at' => '2090-01-02 00:00:00', 'ends_at' => '2090-01-02 03:00:00', 'reason' => 'Maintenance']);
        $this->transition($r, 'confirm')->assertUnprocessable()->assertJsonValidationErrors('starts_at');
        $closure->update(['starts_at' => '2090-01-02 02:00:00']);
        $this->transition($r, 'confirm')->assertOk();
    }

    public function test_inactive_mountain_basecamp_or_trail_prevents_confirmation_not_drafts(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $this->quota($t);
        $r = $this->draft($t);
        foreach ([$t->basecamp->mountain, $t->basecamp, $t] as $parent) {
            $parent->update(['status' => 'inactive']);
            $this->transition($r, 'confirm')->assertUnprocessable();
            $parent->update(['status' => 'active']);
        }
        $this->transition($r, 'confirm')->assertOk();
    }

    public function test_cancel_requires_reason_releases_allocation_and_preserves_history(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $this->quota($t);
        $r = $this->draft($t);
        $this->transition($r, 'confirm')->assertOk();
        $this->transition($r, 'cancel')->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->transition($r, 'cancel', ['reason' => 'Schedule changed'])->assertOk();
        $this->assertSame('cancelled', $r->fresh()->status);
        $this->assertSame('cancelled', $r->participants()->first()->attendance_status);
        $this->assertSame(0, app(ReservationCapacity::class)->used($t->id, '2090-01-01'));
        $this->assertSame('Schedule changed', $r->statusLogs()->latest('id')->first()->reason);
        $count = $r->statusLogs()->count();
        $this->transition($r, 'cancel', ['reason' => 'Retry'])->assertOk();
        $this->assertSame($count, $r->statusLogs()->count());
        $this->transition($r, 'confirm')->assertForbidden();
        $this->deleteJson('/admin/reservations/'.$r->id)->assertMethodNotAllowed();
    }

    public function test_started_and_attendance_records_cannot_be_confirmed_or_cancelled(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $this->quota($t);
        $r = $this->draft($t);
        $this->travelTo($r->starts_at);
        $this->transition($r, 'confirm')->assertUnprocessable();
        $this->transition($r, 'cancel', ['reason' => 'Test'])->assertUnprocessable();
        $this->travelBack();
        $r->participants()->first()->update(['attendance_status' => 'checked_in']);
        $this->transition($r, 'confirm')->assertUnprocessable();
        $this->transition($r, 'cancel', ['reason' => 'Test'])->assertUnprocessable();
    }

    public function test_invalid_counts_duplicate_hikers_leader_and_forged_server_fields(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $h = Hiker::factory()->create();
        foreach ([['type' => 'group'], ['leader_index' => 5], ['participants' => []], ['participants' => [['full_name' => 'One'], ['full_name' => 'Two']]], ['participants' => [['hiker_id' => $h->id], ['hiker_id' => $h->id]], 'type' => 'group'], ['participants' => [['full_name' => 'X', 'attendance_status' => 'checked_in']]], ['status' => 'confirmed'], ['code' => 'FORGED'], ['booked_by' => 999], ['starts_at' => '2020-01-01T08:00'], ['expected_return_at' => '2090-01-01T08:00']] as $extra) {
            $this->postJson('/admin/reservations', $this->data($t, $extra))->assertUnprocessable();
        }
    }

    public function test_draft_edit_syncs_participants_without_mutating_shared_profiles_or_parent(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $r = $this->draft($t);
        $h = $r->participants()->first()->hiker;
        $p = $r->participants()->first();
        $this->putJson('/admin/reservations/'.$r->id, $this->data($t, ['participants' => [['hiker_id' => $h->id]], 'notes' => 'Changed']))->assertOk();
        $this->assertSame($p->id, $r->participants()->first()->id);
        $this->putJson('/admin/reservations/'.$r->id, $this->data($t, ['participants' => [['hiker_id' => $h->id, 'full_name' => 'Overwrite']]]))->assertUnprocessable();
        $this->assertSame('Fictional Hiker', $h->fresh()->full_name);
        $other = HikingTrail::factory()->create();
        $this->putJson('/admin/reservations/'.$r->id, $this->data($other))->assertUnprocessable();
        $this->postJson('/admin/reservations', $this->data($t, ['hiking_trail_id' => $other->id]))->assertNotFound();
    }

    public function test_scope_for_pages_tables_options_hikers_and_forged_ids(): void
    {
        $super = $this->actor();
        $own = HikingTrail::factory()->create();
        $foreign = HikingTrail::factory()->create();
        $a = $this->draft($own);
        $b = $this->draft($foreign);
        $admin = $this->actor('basecamp_admin', ['reservations.update', 'reservations.confirm', 'reservations.cancel']);
        UserBasecamp::create(['user_id' => $admin->id, 'basecamp_id' => $own->basecamp_id, 'is_active' => true]);
        $this->get('/admin/reservations')->assertOk()->assertViewHas('records', fn ($rows) => $rows->total() === 1);
        $this->get('/admin/reservations/'.$b->id)->assertNotFound();
        $this->get('/admin/reservations/'.$b->id.'/edit')->assertNotFound();
        $this->transition($b, 'cancel', ['reason' => 'Test'])->assertNotFound();
        $this->getJson('/admin/data/reservations')->assertJsonPath('recordsTotal', 1);
        $this->getJson('/admin/data/reservations?filters[basecamp_id]='.$foreign->basecamp_id)->assertJsonPath('recordsFiltered', 0);
        $this->getJson('/admin/reservation-options/trails?context=form')->assertJsonCount(1, 'results');
        $this->getJson('/admin/reservation-options/hikers?context=form')->assertJsonCount(1, 'results');
        $this->postJson('/admin/reservations', $this->data($own, ['participants' => [['hiker_id' => $b->participants()->first()->hiker_id]]]))->assertNotFound();
        $this->postJson('/admin/reservations', $this->data($foreign))->assertNotFound();
        $this->get('/admin/reservations/'.$a->id.'/participants/'.$b->participants()->first()->id)->assertNotFound();
    }

    public function test_individual_action_permissions_and_mountain_scope(): void
    {
        $super = $this->actor();
        $t = HikingTrail::factory()->create();
        $r = $this->draft($t);
        $admin = $this->actor('mountain_admin');
        UserMountain::create(['user_id' => $admin->id, 'mountain_id' => $t->basecamp->mountain_id, 'is_active' => true]);
        $this->get('/admin/reservations/'.$r->id)->assertOk();
        $this->transition($r, 'confirm')->assertForbidden();
        $this->transition($r, 'cancel', ['reason' => 'Test'])->assertForbidden();
        $this->putJson('/admin/reservations/'.$r->id, $this->data($t))->assertForbidden();
        Role::where('name', 'mountain_admin')->first()->permissions()->attach(Permission::where('name', 'reservations.confirm')->first());
        $this->quota($t);
        $this->transition($r, 'confirm')->assertOk();
    }

    public function test_quota_reduction_and_new_closures_require_consistent_staff_review(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $q = $this->quota($t, 5);
        $r = $this->draft($t);
        $this->transition($r, 'confirm')->assertOk();
        $this->putJson('/admin/trail_quotas/'.$q->id, ['hiking_trail_id' => $t->id, 'quota_date' => '2090-01-01', 'capacity' => 0])->assertUnprocessable()->assertJsonValidationErrors('capacity');
        $data = ['hiking_trail_id' => $t->id, 'starts_at' => '2090-01-01T09:00', 'ends_at' => '2090-01-01T12:00', 'reason' => 'Staff closure'];
        $this->postJson('/admin/trail_closures', $data)->assertUnprocessable()->assertJsonValidationErrors('acknowledge_reservation_conflicts');
        $this->postJson('/admin/trail_closures', $data + ['acknowledge_reservation_conflicts' => true])->assertCreated();
        $this->assertSame('confirmed', $r->fresh()->status);
        $closure = $t->closures()->firstOrFail();
        $this->get('/admin/trail_closures/'.$closure->id)->assertOk()->assertSee($r->code);
        $this->get('/admin/reservations/'.$r->id)->assertSee(__('reservations.closure_conflicts'));
    }

    public function test_audit_failure_rolls_back_hiker_reservation_logs_status_and_attendance(): void
    {
        $actor = $this->actor();
        $t = HikingTrail::factory()->create();
        $this->quota($t);
        $r = $this->draft($t);
        $count = Reservation::count();
        $hikers = Hiker::count();
        $audit = \Mockery::mock(AuditWriter::class);
        $audit->shouldReceive('record')->andThrow(new \RuntimeException('audit failed'));
        $this->app->instance(AuditWriter::class, $audit);
        $s = app(ReservationAdministration::class);
        foreach ([fn () => $s->save($actor, null, $this->data($t)), fn () => $s->transition($actor, $r->id, 'confirm'), fn () => $s->transition($actor, $r->id, 'cancel', 'Test')] as $operation) {
            try {
                $operation();
                $this->fail('Expected audit failure');
            } catch (\RuntimeException $e) {
                $this->assertSame('audit failed', $e->getMessage());
            }
        }
        $this->assertSame($count, Reservation::count());
        $this->assertSame($hikers, Hiker::count());
        $this->assertSame('draft', $r->fresh()->status);
        $this->assertSame('registered', $r->participants()->first()->attendance_status);
        $this->assertSame(1, $r->statusLogs()->count());
    }

    public function test_bilingual_views_filters_pagination_and_permission_registration(): void
    {
        $this->actor();
        $t = HikingTrail::factory()->create();
        $r = $this->draft($t);
        $before = DB::table('role_permissions')->count();
        $this->artisan('basecamp:register-reservation-permissions')->assertSuccessful();
        $this->artisan('basecamp:register-reservation-permissions')->assertSuccessful();
        $this->assertSame($before, DB::table('role_permissions')->count());
        foreach (['id', 'en'] as $locale) {
            foreach (['/admin/reservations', '/admin/reservations/create', '/admin/reservations/'.$r->id, '/admin/reservations/'.$r->id.'/edit', '/admin/reservations/'.$r->id.'/transition/confirm', '/admin/reservations/'.$r->id.'/transition/cancel'] as $path) {
                $this->withSession(['locale' => $locale])->get($path)->assertOk()->assertDontSee('reservations.draft_hint');
            }
        }
        $this->getJson('/admin/data/reservations?filters[status]=draft&filters[type]=individual&filters[date_from]=2090-01-01&filters[date_to]=2090-01-01')->assertOk()->assertJsonPath('recordsFiltered', 1);
    }

    public function test_revoked_scope_and_permission_are_rechecked_by_transactional_services(): void
    {
        $this->actor();
        $trail = HikingTrail::factory()->create();
        $reservation = $this->draft($trail);
        $actor = $this->actor('basecamp_admin', ['reservations.update', 'reservations.confirm']);
        $assignment = UserBasecamp::create(['user_id' => $actor->id, 'basecamp_id' => $trail->basecamp_id, 'is_active' => true]);
        $this->get('/admin/reservations/'.$reservation->id.'/edit')->assertOk();
        Role::where('name', 'basecamp_admin')->first()->permissions()->detach(Permission::where('name', 'reservations.confirm')->value('id'));
        $this->transition($reservation, 'confirm')->assertForbidden();
        $assignment->update(['is_active' => false]);
        $this->getJson('/admin/data/reservations')->assertJsonPath('recordsTotal', 0);
        $this->getJson('/admin/reservation-options/hikers?context=form')->assertJsonCount(0, 'results');
        $this->expectException(ModelNotFoundException::class);
        app(ReservationAdministration::class)->save($actor, $reservation->id, $this->data($trail));
    }

    public function test_cancel_group_rolls_back_every_participant_when_later_audit_fails(): void
    {
        $actor = $this->actor();
        $trail = HikingTrail::factory()->create();
        $this->quota($trail, 2);
        $reservation = $this->draft($trail, ['type' => 'group', 'participants' => [['full_name' => 'One'], ['full_name' => 'Two']]]);
        $this->transition($reservation, 'confirm')->assertOk();
        $calls = 0;
        $audit = \Mockery::mock(AuditWriter::class);
        $audit->shouldReceive('record')->andReturnUsing(function () use (&$calls) {
            if (++$calls === 2) {
                throw new \RuntimeException('later audit failed');
            }
        });
        $this->app->instance(AuditWriter::class, $audit);
        try {
            app(ReservationAdministration::class)->transition($actor, $reservation->id, 'cancel', 'Group change');
            $this->fail('Expected audit failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('later audit failed', $e->getMessage());
        }
        $this->assertSame('confirmed', $reservation->fresh()->status);
        $this->assertSame(2, $reservation->participants()->where('attendance_status', 'registered')->count());
        $this->assertSame(2, $reservation->statusLogs()->count());
        $this->assertSame(2, app(ReservationCapacity::class)->used($trail->id, '2090-01-01'));
    }

    public function test_future_operational_statuses_keep_allocations_without_enabling_transitions(): void
    {
        $this->actor();
        $trail = HikingTrail::factory()->create();
        $this->quota($trail, 2);
        $reservation = $this->draft($trail);
        $this->transition($reservation, 'confirm')->assertOk();
        foreach (['in_progress', 'completed'] as $status) {
            $reservation->update(['status' => $status]);
            $this->assertSame(1, app(ReservationCapacity::class)->used($trail->id, '2090-01-01'));
            $this->transition($reservation, 'cancel', ['reason' => 'Test'])->assertForbidden();
        }
        $this->postJson('/admin/reservations/'.$reservation->id.'/completed')->assertNotFound();
    }

    public function test_participant_contacts_are_saved_displayed_scoped_and_never_overwrite_existing_profiles(): void
    {
        $this->actor();
        $trail = HikingTrail::factory()->create();
        $reservation = $this->draft($trail, ['participants' => [['full_name' => 'Contact Hiker', 'phone' => '+62 812-0000-1234', 'email' => 'hiker@example.test']]]);
        $hiker = $reservation->participants()->first()->hiker;
        $this->assertSame('+62 812-0000-1234', $hiker->phone);
        $this->assertSame('hiker@example.test', $hiker->email);
        $this->get('/admin/reservations/'.$reservation->id)->assertOk()->assertSee('hiker@example.test')->assertSee('+62 812-0000-1234');
        $this->get('/admin/reservations/'.$reservation->id.'/edit')->assertOk()->assertViewHas('rows', fn ($rows) => $rows[0]['phone'] === '+62 812-0000-1234' && $rows[0]['email'] === 'hiker@example.test');
        $this->getJson('/admin/reservation-options/hikers?context=form')->assertOk()->assertJsonPath('results.0.phone', '+62 812-0000-1234')->assertJsonPath('results.0.email', 'hiker@example.test');
        foreach ([['phone' => '0812'], ['email' => 'change@example.test']] as $contact) {
            $this->putJson('/admin/reservations/'.$reservation->id, $this->data($trail, ['participants' => [['hiker_id' => $hiker->id] + $contact]]))->assertUnprocessable();
        }
        $this->assertSame('+62 812-0000-1234', $hiker->fresh()->phone);
        $this->assertSame('hiker@example.test', $hiker->fresh()->email);
        foreach (AuditLog::all() as $audit) {
            $payload = json_encode([$audit->old_values, $audit->new_values]);
            $this->assertStringNotContainsString('hiker@example.test', $payload);
            $this->assertStringNotContainsString('812-0000-1234', $payload);
        }
        $actor = $this->actor('basecamp_admin');
        $this->getJson('/admin/reservation-options/hikers?context=form')->assertForbidden();
        $otherCamp = Basecamp::factory()->create();
        UserBasecamp::create(['user_id' => $actor->id, 'basecamp_id' => $otherCamp->id, 'is_active' => true]);
        $this->getJson('/admin/reservation-options/hikers?context=form')->assertOk()->assertJsonCount(0, 'results');
    }

    public function test_invalid_contact_data_is_rejected_without_creating_profiles(): void
    {
        $this->actor();
        $trail = HikingTrail::factory()->create();
        $before = Hiker::count();
        foreach ([['email' => 'invalid'], ['email' => str_repeat('a', 250).'@example.test'], ['phone' => str_repeat('1', 41)], ['phone' => ['invalid']]] as $contact) {
            $this->postJson('/admin/reservations', $this->data($trail, ['participants' => [['full_name' => 'Test'] + $contact]]))->assertUnprocessable();
        }
        $this->assertSame($before, Hiker::count());
        $reservation = $this->draft($trail, ['participants' => [['full_name' => 'No contact', 'phone' => '', 'email' => '']]]);
        $hiker = $reservation->participants()->first()->hiker;
        $this->assertNull($hiker->phone);
        $this->assertNull($hiker->email);
    }
}
