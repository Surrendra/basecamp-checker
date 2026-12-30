<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Basecamp;
use App\Models\BasecampSetting;
use App\Models\Mountain;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserBasecamp;
use App\Models\UserMountain;
use App\Services\Administration\AuditWriter;
use App\Services\Administration\MasterData;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MasterDataTest extends TestCase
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

    private function user(string $role = 'super_admin', array $grants = []): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $record = Role::where('name', $role)->firstOrFail();
        $record->permissions()->syncWithoutDetaching(Permission::whereIn('name', $grants)->pluck('id'));
        $user->roles()->attach($record);

        return $user;
    }

    private function login(User $user): static
    {
        return $this->actingAs($user)->withSession(['password_hash_web' => $user->password]);
    }

    private function mountainData(array $extra = []): array
    {
        return $extra + ['code' => 'P4-M', 'name' => 'Phase Four Mountain', 'description' => 'Fictional description', 'elevation_meters' => '2500.25'];
    }

    private function campData(Mountain $mountain, array $extra = []): array
    {
        return $extra + ['mountain_id' => $mountain->id, 'code' => 'P4-BC', 'name' => 'Phase Four Camp', 'subdomain' => 'phase-four',
            'address' => 'Fictional address', 'latitude' => '-8.1234567', 'longitude' => '115.1234567', 'contact_phone' => '000-test', 'daily_capacity' => 50];
    }

    private function mountainAssignment(User $user, Mountain $mountain): UserMountain
    {
        return UserMountain::create(['user_id' => $user->id, 'mountain_id' => $mountain->id, 'is_active' => true]);
    }

    private function campAssignment(User $user, Basecamp $camp): UserBasecamp
    {
        return UserBasecamp::create(['user_id' => $user->id, 'basecamp_id' => $camp->id, 'is_active' => true]);
    }

    public function test_super_admin_can_create_read_edit_and_change_both_master_statuses(): void
    {
        $this->login($this->user());
        $id = $this->postJson('/admin/mountains', $this->mountainData())->assertCreated()->assertJsonPath('success', true)->json('data.id');
        $mountain = Mountain::findOrFail($id);
        $campId = $this->postJson('/admin/basecamps', $this->campData($mountain, ['subdomain' => '  Phase-Four  ']))->assertCreated()->json('data.id');
        $this->assertDatabaseHas('basecamps', ['id' => $campId, 'subdomain' => 'phase-four', 'status' => 'active']);
        foreach (['mountains' => $id, 'basecamps' => $campId] as $resource => $recordId) {
            $this->get('/admin/'.$resource)->assertOk()->assertSee('data-admin-table="'.$resource.'"', false);
            $this->get('/admin/'.$resource.'/'.$recordId)->assertOk();
            $this->withHeader('X-Admin-Fragment', 'form')->get('/admin/'.$resource.'/'.$recordId.'/edit')->assertOk()->assertSee('data-admin-form', false)->assertDontSee('<html', false);
            $data = $resource === 'mountains' ? $this->mountainData(['name' => 'Updated Mountain']) : $this->campData($mountain, ['name' => 'Updated Camp']);
            $this->putJson('/admin/'.$resource.'/'.$recordId, $data)->assertOk();
            $this->patchJson('/admin/'.$resource.'/'.$recordId.'/status', ['status' => 'inactive'])->assertOk()->assertJsonPath('data.status', 'inactive');
            $this->patchJson('/admin/'.$resource.'/'.$recordId.'/status', ['status' => 'active'])->assertOk()->assertJsonPath('data.status', 'active');
            $this->assertDatabaseHas($resource, ['id' => $recordId, 'status' => 'active']);
            $this->assertSame(4, AuditLog::where('subject_table', $resource)->where('subject_id', $recordId)->count());
        }
    }

    public function test_reservation_switch_is_saved_audited_and_published_without_touching_other_settings(): void
    {
        $this->login($this->user());
        $mountain = Mountain::factory()->create(['status' => 'active']);
        $id = $this->postJson('/admin/basecamps', $this->campData($mountain))->assertCreated()->json('data.id');
        $public = fn () => $this->withHeaders(['X-Basecamp-Host' => 'phase-four.basecamp.test'])->getJson('/api/public/basecamp')->assertOk();
        $public()->assertJsonPath('data.reservations_enabled', false);

        $this->putJson('/admin/basecamps/'.$id, $this->campData($mountain, ['reservations_enabled' => '1']))->assertOk();
        $public()->assertJsonPath('data.reservations_enabled', true)->assertJsonPath('data.online_booking_available', false);
        $log = AuditLog::where('subject_table', 'basecamps')->where('subject_id', $id)->latest('id')->firstOrFail();
        $this->assertSame(['reservations_enabled' => false], $log->old_values);
        $this->assertTrue($log->new_values['reservations_enabled']);
        $this->withHeader('X-Admin-Fragment', 'form')->get('/admin/basecamps/'.$id.'/edit')->assertOk()->assertSee('<option value="1" selected', false);

        // Omitting the field, or resending the same value, changes and audits nothing.
        BasecampSetting::where('basecamp_id', $id)->update(['public_name' => 'Kept Name']);
        $count = AuditLog::count();
        $this->putJson('/admin/basecamps/'.$id, $this->campData($mountain))->assertOk();
        $this->putJson('/admin/basecamps/'.$id, $this->campData($mountain, ['reservations_enabled' => '1']))->assertOk();
        $this->assertSame($count, AuditLog::count());
        $public()->assertJsonPath('data.reservations_enabled', true);

        $this->putJson('/admin/basecamps/'.$id, $this->campData($mountain, ['reservations_enabled' => '0']))->assertOk();
        $public()->assertJsonPath('data.reservations_enabled', false)->assertJsonPath('data.basecamp.name', 'Kept Name');
        $this->assertSame(1, BasecampSetting::where('basecamp_id', $id)->count());
    }

    public function test_reservation_switch_rejects_invalid_values_mountains_and_out_of_scope_basecamps(): void
    {
        $camp = Basecamp::factory()->create();
        $foreign = Basecamp::factory()->create();
        $this->login($this->user());
        foreach (['', 'yes', 2] as $value) {
            $this->putJson('/admin/basecamps/'.$camp->id, $this->campData($camp->mountain, ['reservations_enabled' => $value]))->assertUnprocessable()->assertJsonValidationErrors('reservations_enabled');
        }
        $this->postJson('/admin/mountains', $this->mountainData(['reservations_enabled' => '1']))->assertUnprocessable()->assertJsonValidationErrors('reservations_enabled');

        $actor = $this->user('basecamp_admin', ['basecamps.view', 'basecamps.update']);
        $this->campAssignment($actor, $camp);
        $this->login($actor)->putJson('/admin/basecamps/'.$foreign->id, $this->campData($foreign->mountain, ['reservations_enabled' => '1']))->assertNotFound();
        $this->assertDatabaseMissing('basecamp_settings', ['basecamp_id' => $foreign->id, 'reservations_enabled' => true]);
    }

    public function test_mountain_validation_rejects_invalid_fields_and_duplicate_codes(): void
    {
        $existing = Mountain::factory()->create();
        $this->login($this->user());
        foreach ([['code' => '', 'name' => ''], ['code' => $existing->code], ['code' => str_repeat('x', 41)],
            ['elevation_meters' => -1], ['elevation_meters' => '100.123'], ['elevation_meters' => 1000000]] as $extra) {
            $this->postJson('/admin/mountains', $this->mountainData($extra))->assertUnprocessable()->assertJsonValidationErrors(array_keys($extra));
        }
        $this->putJson('/admin/mountains/'.$existing->id, $this->mountainData(['code' => $existing->code]))->assertOk();
        $this->assertDatabaseMissing('mountains', ['code' => 'P4-M']);
    }

    public function test_basecamp_validation_enforces_database_ranges_and_unique_identifiers(): void
    {
        $camp = Basecamp::factory()->create();
        $this->login($this->user());
        foreach ([['code' => $camp->code], ['subdomain' => strtoupper($camp->subdomain)], ['daily_capacity' => -1], ['daily_capacity' => 1.5],
            ['daily_capacity' => 4294967296], ['latitude' => 91], ['longitude' => -181], ['latitude' => '1.12345678'],
            ['mountain_id' => 999999999], ['name' => ''], ['contact_phone' => str_repeat('x', 41)]] as $extra) {
            $this->postJson('/admin/basecamps', $this->campData($camp->mountain, $extra))->assertUnprocessable()->assertJsonValidationErrors(array_keys($extra));
        }
        $this->putJson('/admin/basecamps/'.$camp->id, $this->campData($camp->mountain, ['code' => $camp->code, 'subdomain' => $camp->subdomain]))->assertOk();
    }

    public function test_all_reserved_and_malformed_subdomains_are_rejected_after_normalization(): void
    {
        $mountain = Mountain::factory()->create();
        $this->login($this->user());
        config(['basecamp.reserved_subdomains' => [...config('basecamp.reserved_subdomains'), 'custom-reserved']]);
        foreach ([...config('basecamp.reserved_subdomains'), ' ADMIN ', '-bad', 'bad-', 'a.b', 'two words', 'https://camp', 'é', str_repeat('a', 64)] as $label) {
            $this->postJson('/admin/basecamps', $this->campData($mountain, ['subdomain' => $label]))->assertUnprocessable()->assertJsonValidationErrors('subdomain');
        }
        $this->assertDatabaseMissing('basecamps', ['code' => 'P4-BC']);
        foreach (['a', str_repeat('b', 63), 'test-123'] as $index => $label) {
            $this->postJson('/admin/basecamps', $this->campData($mountain, ['code' => 'BOUNDARY-'.$index, 'subdomain' => $label]))->assertCreated();
        }
    }

    public function test_text_limits_fit_existing_utf8mb4_text_columns(): void
    {
        $this->login($this->user());
        $text = str_repeat('🌿', 16000);
        $this->postJson('/admin/mountains', $this->mountainData(['description' => $text]))->assertCreated();
        $mountain = Mountain::where('code', 'P4-M')->firstOrFail();
        $this->assertSame($text, $mountain->description);
        $this->postJson('/admin/basecamps', $this->campData($mountain, ['address' => $text]))->assertCreated();
        $this->postJson('/admin/basecamps', $this->campData($mountain, ['code' => 'P4-OTHER', 'subdomain' => 'p4-other', 'address' => $text.'🌿']))
            ->assertUnprocessable()->assertJsonValidationErrors('address');
    }

    public function test_no_permissions_are_added_to_existing_scoped_roles(): void
    {
        foreach (['mountain_admin', 'basecamp_admin', 'basecamp_staff'] as $role) {
            $actor = $this->user($role);
            $this->assertFalse($actor->hasPermission('mountains.view'));
            $this->assertFalse($actor->hasPermission('basecamps.create'));
            $this->login($actor);
            foreach (['mountains', 'basecamps'] as $resource) {
                $this->getJson('/admin/'.$resource)->assertForbidden();
                $this->getJson('/admin/'.$resource.'/create')->assertForbidden();
                $this->getJson('/admin/data/'.$resource)->assertForbidden();
                $this->postJson('/admin/'.$resource, [])->assertForbidden();
            }
            $this->get('/dashboard')->assertOk()->assertDontSee('href="'.route('admin.mountains.index').'"', false);
        }
    }

    public function test_scoped_mountain_admin_cannot_read_or_mutate_other_resources(): void
    {
        $camp = Basecamp::factory()->create(['name' => 'Inside camp']);
        $other = Basecamp::factory()->create(['name' => 'Outside camp']);
        $actor = $this->user('mountain_admin', ['mountains.view', 'mountains.create', 'mountains.update', 'mountains.delete', 'basecamps.view', 'basecamps.create', 'basecamps.update', 'basecamps.delete']);
        $this->mountainAssignment($actor, $camp->mountain);
        $this->login($actor);
        foreach (['mountains' => $other->mountain_id, 'basecamps' => $other->id] as $resource => $id) {
            $this->getJson('/admin/'.$resource.'/'.$id)->assertNotFound();
            $this->getJson('/admin/'.$resource.'/'.$id.'/edit')->assertNotFound();
            $this->putJson('/admin/'.$resource.'/'.$id, [])->assertNotFound();
            $this->patchJson('/admin/'.$resource.'/'.$id.'/status', ['status' => 'inactive'])->assertNotFound();
            $this->getJson('/admin/data/'.$resource)->assertOk()->assertJsonPath('recordsTotal', 1)->assertJsonCount(1, 'data');
        }
        $this->get('/admin/basecamps')->assertOk()->assertSee('Inside camp')->assertDontSee('Outside camp');
        $this->get('/admin/mountains/'.$camp->mountain_id)->assertOk()->assertSee('Inside camp')->assertDontSee('Outside camp');
        $this->postJson('/admin/mountains', $this->mountainData())->assertForbidden();
        $this->postJson('/admin/basecamps', $this->campData($other->mountain))->assertForbidden();
        $this->postJson('/admin/basecamps', $this->campData($camp->mountain))->assertCreated();
        $this->putJson('/admin/mountains/'.$camp->mountain_id, $this->mountainData())->assertOk();
    }

    public function test_basecamp_scope_does_not_grant_sibling_or_parent_management(): void
    {
        $camp = Basecamp::factory()->create(['name' => 'Assigned camp']);
        $sibling = Basecamp::factory()->create(['mountain_id' => $camp->mountain_id, 'name' => 'Hidden sibling']);
        $actor = $this->user('basecamp_admin', ['mountains.view', 'mountains.update', 'mountains.delete', 'basecamps.view', 'basecamps.create', 'basecamps.update', 'basecamps.delete']);
        $this->campAssignment($actor, $camp);
        $this->login($actor);
        $this->get('/admin/mountains/'.$camp->mountain_id)->assertOk()->assertSee('Assigned camp')->assertDontSee('Hidden sibling');
        $this->getJson('/admin/basecamps/'.$sibling->id)->assertNotFound();
        $this->putJson('/admin/mountains/'.$camp->mountain_id, $this->mountainData())->assertForbidden();
        $this->patchJson('/admin/mountains/'.$camp->mountain_id.'/status', ['status' => 'inactive'])->assertForbidden();
        $this->postJson('/admin/basecamps', $this->campData($camp->mountain))->assertForbidden();
        $this->get('/admin/basecamps/create')->assertForbidden();
        $this->putJson('/admin/basecamps/'.$camp->id, $this->campData($camp->mountain))->assertOk();
        $this->getJson('/admin/data/basecamps')->assertJsonPath('recordsTotal', 1);
    }

    public function test_parent_cannot_change_even_for_super_admin_or_to_another_authorized_mountain(): void
    {
        $camp = Basecamp::factory()->create();
        $other = Mountain::factory()->create();
        $this->login($this->user());
        $this->putJson('/admin/basecamps/'.$camp->id, $this->campData($other))->assertUnprocessable()->assertJsonValidationErrors('mountain_id');
        $this->assertSame($camp->mountain_id, $camp->fresh()->mountain_id);
        $this->assertSame(0, AuditLog::where('subject_table', 'basecamps')->where('subject_id', $camp->id)->count());
    }

    public function test_injected_ids_and_status_cannot_bypass_authorized_targets(): void
    {
        $camp = Basecamp::factory()->create();
        $this->login($this->user());
        foreach (['id', 'basecamp_id', 'status'] as $field) {
            $value = $field === 'status' ? 'inactive' : 123;
            $this->putJson('/admin/basecamps/'.$camp->id, $this->campData($camp->mountain, [$field => $value]))->assertUnprocessable()->assertJsonValidationErrors($field);
            $this->postJson('/admin/mountains', $this->mountainData([$field => $value]))->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->patchJson('/admin/basecamps/'.$camp->id.'/status', ['status' => 'inactive', 'basecamp_id' => 123])->assertUnprocessable();
        $this->postJson('/admin/mountains', $this->mountainData(['mountain_id' => $camp->mountain_id]))->assertUnprocessable();
        $this->assertSame('active', $camp->fresh()->status);
    }

    public function test_view_update_and_deactivation_permissions_are_independent(): void
    {
        $camp = Basecamp::factory()->create();
        $actor = $this->user('mountain_admin', ['mountains.view', 'basecamps.view']);
        $this->mountainAssignment($actor, $camp->mountain);
        $this->login($actor);
        foreach (['mountains' => $camp->mountain_id, 'basecamps' => $camp->id] as $resource => $id) {
            $this->get('/admin/'.$resource.'/'.$id)->assertOk();
            $this->get('/admin/'.$resource.'/'.$id.'/edit')->assertForbidden();
            $this->putJson('/admin/'.$resource.'/'.$id, [])->assertForbidden();
            $this->patchJson('/admin/'.$resource.'/'.$id.'/status', ['status' => 'inactive'])->assertForbidden();
            $this->patchJson('/admin/'.$resource.'/'.$id.'/status', ['status' => 'active'])->assertForbidden();
            $actor->roles()->first()->permissions()->attach(Permission::where('name', $resource.'.update')->value('id'));
            $this->get('/admin/'.$resource.'/'.$id.'/edit')->assertOk();
            $this->patchJson('/admin/'.$resource.'/'.$id.'/status', ['status' => 'inactive'])->assertForbidden();
            $actor->roles()->first()->permissions()->attach(Permission::where('name', $resource.'.delete')->value('id'));
            $this->patchJson('/admin/'.$resource.'/'.$id.'/status', ['status' => 'inactive'])->assertOk();
            $this->patchJson('/admin/'.$resource.'/'.$id.'/status', ['status' => 'active'])->assertOk();
        }
    }

    public function test_revoked_assignments_and_disabled_roles_remove_scope_immediately(): void
    {
        $camp = Basecamp::factory()->create();
        $actor = $this->user('mountain_admin', ['mountains.view', 'basecamps.view', 'basecamps.update']);
        $assignment = $this->mountainAssignment($actor, $camp->mountain);
        $this->login($actor)->getJson('/admin/data/basecamps')->assertJsonPath('recordsTotal', 1);
        $assignment->update(['revoked_at' => now()]);
        $this->getJson('/admin/data/basecamps')->assertJsonPath('recordsTotal', 0);
        $this->get('/admin/basecamps/'.$camp->id)->assertNotFound();
        $assignment->update(['revoked_at' => null]);
        $actor->roles()->first()->update(['is_active' => false]);
        $this->getJson('/admin/data/basecamps')->assertForbidden();
    }

    public function test_table_search_filters_counts_pagination_and_order_remain_scoped(): void
    {
        $mountain = Mountain::factory()->create();
        Basecamp::factory()->count(22)->create(['mountain_id' => $mountain->id]);
        $inactive = Basecamp::factory()->create(['mountain_id' => $mountain->id, 'name' => 'Unique Inactive Needle', 'status' => 'inactive']);
        $foreign = Basecamp::factory()->create(['name' => 'Foreign Needle']);
        $actor = $this->user('mountain_admin', ['mountains.view', 'basecamps.view']);
        $this->mountainAssignment($actor, $mountain);
        $this->login($actor);
        $this->getJson('/admin/data/basecamps?draw=3&start=10&length=10&order[0][column]=1&order[0][dir]=desc')
            ->assertJsonPath('draw', 3)->assertJsonPath('recordsTotal', 23)->assertJsonCount(10, 'data');
        $this->getJson('/admin/data/basecamps?search[value]=Needle&filters[status]=inactive')->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.id', $inactive->id);
        $this->getJson('/admin/data/basecamps?filters[mountain_id]='.$foreign->mountain_id)->assertJsonPath('recordsTotal', 23)->assertJsonPath('recordsFiltered', 0);
        $this->get('/admin/basecamps?status=inactive&search=Needle')->assertOk()->assertSee('Unique Inactive Needle')->assertDontSee('Foreign Needle');
        $this->getJson('/admin/data/basecamps?order[0][column]=2&order[0][dir]=asc')->assertUnprocessable();
        $this->getJson('/admin/data/mountains?order[0][column]=2&order[0][dir]=desc')->assertOk();
        $this->getJson('/admin/data/basecamps?filters[status]=invalid')->assertUnprocessable();
        $this->getJson('/admin/data/basecamps?length=-1')->assertUnprocessable();
    }

    public function test_parent_and_filter_options_use_separate_permissions_and_scopes(): void
    {
        $camp = Basecamp::factory()->create();
        $other = Mountain::factory()->create();
        $actor = $this->user('mountain_admin', ['basecamps.create', 'basecamps.view']);
        $this->mountainAssignment($actor, $camp->mountain);
        $this->login($actor);
        $this->getJson('/admin/options/mountains?context=master-parent')->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.id', (string) $camp->mountain_id);
        $this->getJson('/admin/options/mountains?context=master-filter')->assertOk()->assertJsonCount(1, 'results');
        $this->getJson('/admin/options/mountains?context=master-parent&q=does-not-exist')->assertJsonCount(0, 'results');
        $baseAdmin = $this->user('basecamp_admin', ['basecamps.view']);
        $this->campAssignment($baseAdmin, $camp);
        $this->login($baseAdmin)->getJson('/admin/options/mountains?context=master-parent')->assertForbidden();
        $this->getJson('/admin/options/mountains?context=master-filter')->assertOk()->assertJsonCount(1, 'results');
        $this->getJson('/admin/options/basecamps?context=master-filter')->assertForbidden();
    }

    public function test_status_is_idempotent_and_does_not_cascade_or_revoke_access(): void
    {
        $camp = Basecamp::factory()->create();
        $actor = $this->user('basecamp_admin', ['basecamps.view']);
        $assignment = $this->campAssignment($actor, $camp);
        $this->login($this->user());
        $before = $assignment->fresh()->getAttributes();
        $this->patchJson('/admin/mountains/'.$camp->mountain_id.'/status', ['status' => 'inactive'])->assertOk();
        $this->assertSame('active', $camp->fresh()->status);
        $this->patchJson('/admin/basecamps/'.$camp->id.'/status', ['status' => 'inactive'])->assertOk();
        $this->patchJson('/admin/basecamps/'.$camp->id.'/status', ['status' => 'inactive'])->assertOk();
        $this->assertSame($before, $assignment->fresh()->getAttributes());
        $this->assertSame(1, AuditLog::where('subject_table', 'basecamps')->where('subject_id', $camp->id)->count());
        $this->login($actor)->get('/admin/basecamps/'.$camp->id)->assertOk();
    }

    public function test_guest_and_inactive_accounts_cannot_access_master_data(): void
    {
        $this->getJson('/admin/data/mountains')->assertUnauthorized();
        $this->get('/admin/basecamps')->assertRedirect('/login');
        $actor = $this->user();
        $actor->update(['is_active' => false]);
        $this->login($actor)->postJson('/admin/mountains', $this->mountainData())->assertUnauthorized();
    }

    public function test_staff_with_explicit_grants_remain_limited_to_their_assigned_basecamp(): void
    {
        $camp = Basecamp::factory()->create();
        $other = Basecamp::factory()->create(['mountain_id' => $camp->mountain_id]);
        $actor = $this->user('basecamp_staff', ['mountains.view', 'mountains.update', 'basecamps.view', 'basecamps.update', 'basecamps.delete']);
        $this->campAssignment($actor, $camp);
        $this->login($actor)->getJson('/admin/data/basecamps')->assertJsonPath('recordsTotal', 1);
        $this->get('/admin/basecamps/'.$other->id.'/edit')->assertNotFound();
        $this->putJson('/admin/basecamps/'.$camp->id, $this->campData($camp->mountain))->assertOk();
        $this->putJson('/admin/mountains/'.$camp->mountain_id, $this->mountainData())->assertForbidden();
        $this->patchJson('/admin/basecamps/'.$camp->id.'/status', ['status' => 'deleted'])->assertUnprocessable();
        $this->patchJson('/admin/basecamps/'.$camp->id.'/status', ['status' => 'inactive'])->assertOk();
        $this->getJson('/admin/data/basecamps?filters[status]=revoked')->assertUnprocessable();
    }

    public function test_permissions_without_assignments_do_not_create_scope(): void
    {
        $camp = Basecamp::factory()->create();
        $actor = $this->user('mountain_admin', ['mountains.view', 'basecamps.view', 'basecamps.create', 'basecamps.update']);
        $this->login($actor)->getJson('/admin/data/mountains')->assertJsonPath('recordsTotal', 0);
        $this->getJson('/admin/data/basecamps')->assertJsonPath('recordsTotal', 0);
        $this->get('/admin/basecamps/'.$camp->id)->assertNotFound();
        $this->get('/admin/basecamps/create')->assertForbidden();
        $this->postJson('/admin/basecamps', $this->campData($camp->mountain))->assertForbidden();
        $this->getJson('/admin/options/mountains?context=master-parent')->assertForbidden();
    }

    public function test_service_rechecks_revoked_scope_and_rejects_parent_transfer(): void
    {
        $camp = Basecamp::factory()->create();
        $other = Mountain::factory()->create();
        $actor = $this->user('mountain_admin', ['basecamps.update']);
        $assignment = $this->mountainAssignment($actor, $camp->mountain);
        $assignment->update(['is_active' => false]);
        try {
            app(MasterData::class)->save($actor, 'basecamps', $camp->id, $this->campData($camp->mountain));
            $this->fail('Revoked scope must be rechecked by the service.');
        } catch (ModelNotFoundException) {
            $this->assertSame($camp->code, $camp->fresh()->code);
        }
        try {
            app(MasterData::class)->save($this->user(), 'basecamps', $camp->id, $this->campData($other));
            $this->fail('Parent transfers must be rejected by the service.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('mountain_id', $exception->errors());
        }
        $this->assertSame($camp->mountain_id, $camp->fresh()->mountain_id);
    }

    public function test_transactions_roll_back_master_data_when_audit_fails(): void
    {
        $actor = $this->user();
        $writer = \Mockery::mock(AuditWriter::class);
        $writer->shouldReceive('record')->once()->andThrow(new \RuntimeException('Simulated audit failure'));
        $this->app->instance(AuditWriter::class, $writer);
        try {
            app(MasterData::class)->save($actor, 'mountains', null, $this->mountainData());
            $this->fail('Expected audit failure.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated audit failure', $e->getMessage());
        }
        $this->assertDatabaseMissing('mountains', ['code' => 'P4-M']);
    }

    public function test_form_and_table_text_are_localized_and_user_values_are_escaped(): void
    {
        $mountain = Mountain::factory()->create(['name' => '<script>unsafe</script>']);
        $this->login($this->user());
        foreach (['id' => 'Tambah gunung', 'en' => 'Add mountain'] as $locale => $label) {
            $this->withSession(['locale' => $locale])->get('/admin/mountains/create')->assertOk()->assertSee($label);
            $this->get('/admin/mountains/'.$mountain->id)->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>unsafe', false);
            $this->get('/admin/basecamps/create')->assertOk()->assertSee('data-admin-select', false);
        }
        $this->getJson('/admin/data/mountains')->assertOk()->assertJsonMissingPath('data.0.description');
    }
}
