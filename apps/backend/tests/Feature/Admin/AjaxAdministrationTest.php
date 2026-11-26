<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Basecamp;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserBasecamp;
use App\Models\UserMountain;
use App\Services\Administration\AccessManager;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AjaxAdministrationTest extends TestCase
{
    private bool $started = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('BASECAMP_RUN_AUTH_TESTS') !== '1') {
            $this->markTestSkipped('Opt in with the isolated Phase 3 test database.');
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
        } parent::tearDown();
    }

    private function user(string $role = 'super_admin', array $attributes = []): User
    {
        $user = User::factory()->create($attributes + ['is_active' => true]);
        $user->roles()->attach(Role::where('name', $role)->firstOrFail());

        return $user;
    }

    private function assign(User $user, Basecamp $camp): UserBasecamp
    {
        return UserBasecamp::create(['user_id' => $user->id, 'basecamp_id' => $camp->id, 'is_active' => true, 'assigned_at' => now()]);
    }

    private function data(array $extra = []): array
    {
        return $extra + ['name' => 'AJAX Staff', 'email' => 'ajax-staff@example.test', 'password' => 'long-test-password',
            'password_confirmation' => 'long-test-password', 'is_active' => true, 'roles' => [Role::where('name', 'hiker')->value('id')],
            'mountains' => [], 'basecamps' => []];
    }

    public function test_user_json_create_update_and_deactivate_reuse_audited_services(): void
    {
        $actor = $this->user();
        $result = $this->actingAs($actor)->postJson('/admin/users', $this->data())->assertCreated()->assertJsonPath('success', true);
        $id = $result->json('data.id');
        $this->putJson('/admin/users/'.$id, $this->data(['name' => 'Updated AJAX Staff', 'password' => null]))->assertOk()->assertJsonPath('data.id', $id);
        $this->deleteJson('/admin/users/'.$id)->assertOk()->assertJsonPath('success', true);
        $this->assertFalse(User::findOrFail($id)->is_active);
        $this->assertDatabaseHas('audit_logs', ['subject_id' => $id, 'action' => 'user.created']);
    }

    public function test_role_json_create_and_update_preserve_permission_assignment(): void
    {
        $this->actingAs($this->user());
        $permission = Permission::firstOrFail();
        $data = ['name' => 'ajax_role', 'label' => 'AJAX role', 'is_active' => true, 'permissions' => [$permission->id]];
        $id = $this->postJson('/admin/roles', $data)->assertCreated()->json('data.id');
        $this->assertTrue(Role::findOrFail($id)->permissions()->whereKey($permission->id)->exists());
        $this->putJson('/admin/roles/'.$id, $data + [])->assertOk()->assertJsonPath('success', true);
    }

    public function test_assignment_json_create_and_revoke_are_atomic_and_audited(): void
    {
        $this->actingAs($this->user());
        $staff = $this->user('basecamp_staff');
        $camp = Basecamp::factory()->create();
        $data = ['user_id' => $staff->id, 'type' => 'basecamp', 'resource_id' => $camp->id];
        $this->postJson('/admin/staff-assignments', $data)->assertCreated()->assertJsonPath('success', true);
        $assignment = UserBasecamp::where('user_id', $staff->id)->firstOrFail();
        $this->postJson('/admin/staff-assignments', $data)->assertUnprocessable()->assertJsonValidationErrors('resource_id');
        $this->deleteJson('/admin/staff-assignments/basecamp/'.$assignment->id)->assertOk()->assertJsonPath('data.id', $assignment->id);
        $this->assertFalse($assignment->fresh()->is_active);
        $this->assertSame(2, AuditLog::where('subject_table', 'user_basecamps')->where('subject_id', $assignment->id)->count());
    }

    public function test_invalid_json_forms_return_standard_422_errors_without_writes(): void
    {
        $this->actingAs($this->user())->postJson('/admin/users', $this->data(['email' => 'invalid', 'password_confirmation' => 'wrong']))
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'password'])->assertJsonStructure(['message', 'errors']);
        $this->assertDatabaseMissing('users', ['email' => 'invalid']);
    }

    public function test_guests_inactive_sessions_and_denied_permissions_return_json(): void
    {
        $this->getJson('/admin/data/users')->assertUnauthorized()->assertJsonStructure(['message']);
        $inactive = $this->user('super_admin', ['is_active' => false]);
        $this->actingAs($inactive)->getJson('/admin/data/users')->assertUnauthorized();
        $this->actingAs($this->user('basecamp_staff'))->getJson('/admin/data/users')->assertForbidden();
        $this->postJson('/admin/users', $this->data())->assertForbidden();
    }

    public function test_unexpected_errors_do_not_expose_debug_or_stack_traces(): void
    {
        $this->actingAs($this->user());
        config(['app.debug' => true]);
        $mock = \Mockery::mock(AccessManager::class);
        $mock->shouldReceive('saveUser')->once()->andThrow(new \RuntimeException('PRIVATE-TRACE-MARKER'));
        $this->app->instance(AccessManager::class, $mock);
        $this->postJson('/admin/users', $this->data())->assertStatus(500)->assertJsonStructure(['message'])
            ->assertJsonMissingPath('exception')->assertJsonMissingPath('trace')->assertDontSee('PRIVATE-TRACE-MARKER');
    }

    public function test_datatable_pagination_search_and_whitelisted_ordering(): void
    {
        $this->actingAs($this->user());
        User::factory()->count(23)->create(['is_active' => true]);
        $total = User::count();
        $this->getJson('/admin/data/users?draw=4&start=10&length=10&order[0][column]=1&order[0][dir]=desc')
            ->assertOk()->assertJsonPath('draw', 4)->assertJsonPath('recordsTotal', $total)->assertJsonCount(10, 'data');
        $target = $this->user('hiker', ['name' => 'Unique Needle Person']);
        $this->getJson('/admin/data/users?search[value]=Unique%20Needle')->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.id', $target->id);
        $this->getJson('/admin/data/users?order[0][column]=2&order[0][dir]=asc')->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->getJson('/admin/data/users?order[0][column]=100&order[0][dir]=asc')->assertUnprocessable();
        $this->getJson('/admin/data/users?length=-1')->assertUnprocessable();
    }

    public function test_user_table_filters_and_columns_cannot_inject_sql(): void
    {
        $actor = $this->user();
        $target = $this->user('hiker', ['is_active' => false]);
        $this->actingAs($actor)->getJson('/admin/data/users?filters[status]=inactive&filters[role]='.$target->roles()->first()->id)
            ->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.id', $target->id);
        $this->getJson('/admin/data/users?order[0][column]=0&order[0][dir]=drop%20table%20users')->assertUnprocessable();
        $this->getJson('/admin/data/users?order[0][column]=0&order[0][dir]=asc&columns[0][data]=password')
            ->assertOk()->assertJsonMissingPath('data.0.password');
        $this->assertDatabaseHas('users', ['id' => $actor->id]);
    }

    public function test_scoped_counts_and_search_do_not_reveal_unrelated_or_shared_accounts(): void
    {
        $admin = $this->user('basecamp_admin');
        $camp = Basecamp::factory()->create();
        $other = Basecamp::factory()->create();
        $this->assign($admin, $camp);
        $inside = $this->user('basecamp_staff', ['name' => 'Inside Staff']);
        $this->assign($inside, $camp);
        $outside = $this->user('basecamp_staff', ['name' => 'Outside Staff']);
        $this->assign($outside, $other);
        $shared = $this->user('basecamp_staff');
        $this->assign($shared, $camp);
        $this->assign($shared, $other);
        $this->actingAs($admin)->getJson('/admin/data/users')->assertOk()->assertJsonPath('recordsTotal', 1)->assertJsonPath('data.0.id', $inside->id);
        $this->getJson('/admin/data/users?search[value]=Outside')->assertJsonPath('recordsTotal', 1)->assertJsonPath('recordsFiltered', 0);
        $this->getJson('/admin/data/basecamp-assignments')->assertOk()->assertJsonPath('recordsTotal', 1);
        $this->getJson('/admin/options/users?q=Staff')->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.id', (string) $inside->id);
        $this->getJson('/admin/options/basecamps')->assertJsonCount(1, 'results')->assertJsonPath('results.0.id', (string) $camp->id);
        $this->getJson('/admin/options/mountains')->assertJsonCount(0, 'results');
        $this->withHeaders(['X-Admin-Fragment' => 'form'])->getJson('/admin/users/'.$outside->id.'/edit')->assertForbidden();
    }

    public function test_remote_options_are_paginated_and_follow_mountain_inheritance(): void
    {
        $admin = $this->user('mountain_admin');
        $camp = Basecamp::factory()->create();
        Basecamp::factory()->create();
        UserMountain::create(['user_id' => $admin->id, 'mountain_id' => $camp->mountain_id, 'is_active' => true]);
        $this->actingAs($admin)->getJson('/admin/options/basecamps')->assertJsonCount(1, 'results');
        $new = Basecamp::factory()->create(['mountain_id' => $camp->mountain_id]);
        $this->getJson('/admin/options/basecamps')->assertJsonCount(2, 'results');
        $this->getJson('/admin/options/mountains')->assertJsonCount(1, 'results');
        $super = $this->user();
        $this->actingAs($super)->withSession(['password_hash_web' => $super->password]);
        User::factory()->count(25)->create();
        $this->getJson('/admin/options/users')->assertOk()->assertJsonCount(20, 'results')->assertJsonPath('pagination.more', true);
        $this->getJson('/admin/options/users?page=2')->assertOk()->assertJsonPath('pagination.more', false);
        $this->getJson('/admin/options/users?page=-1')->assertUnprocessable();
    }

    public function test_role_options_cannot_delegate_super_or_excess_permissions(): void
    {
        $admin = $this->user('basecamp_admin');
        $camp = Basecamp::factory()->create();
        $this->assign($admin, $camp);
        $result = $this->actingAs($admin)->getJson('/admin/options/roles')->assertOk();
        $superId = (string) Role::where('name', 'super_admin')->value('id');
        $this->assertNotContains($superId, array_column($result->json('results'), 'id'));
        $this->postJson('/admin/users', $this->data(['roles' => [(int) $superId]]))->assertForbidden();
    }

    public function test_edit_fragments_contain_only_form_markup_and_authorized_selected_values(): void
    {
        $this->actingAs($this->user());
        $staff = $this->user('basecamp_staff');
        $camp = Basecamp::factory()->create();
        $this->assign($staff, $camp);
        $result = $this->withHeaders(['X-Admin-Fragment' => 'form'])->getJson('/admin/users/'.$staff->id.'/edit')->assertOk();
        $result->assertSee('data-admin-form', false)->assertSee('multiple', false)->assertSee($camp->name)->assertDontSee('<html', false);
        $this->assertMatchesRegularExpression('/value="'.$camp->id.'"\s+selected/', $result->getContent());
        $this->putJson('/admin/users/'.$staff->id, $this->data(['email' => $staff->email, 'roles' => [Role::where('name', 'basecamp_staff')->value('id')], 'basecamps' => [999999999]]))
            ->assertUnprocessable()->assertJsonValidationErrors('basecamps.0');
    }

    public function test_role_permission_and_assignment_tables_use_protocol_and_localization(): void
    {
        $this->actingAs($this->user())->withSession(['locale' => 'en']);
        foreach (['roles', 'permissions', 'role-matrix', 'mountain-assignments', 'basecamp-assignments'] as $resource) {
            $this->getJson('/admin/data/'.$resource.'?draw=2&length=10')->assertOk()
                ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])->assertJsonPath('draw', 2);
        }
        $this->getJson('/admin/data/roles?order[0][column]=3&order[0][dir]=desc')->assertOk();
        $this->getJson('/admin/data/permissions?filters[module]=users')->assertOk()->assertJsonPath('recordsFiltered', 4);
        $role = Role::where('name', 'super_admin')->firstOrFail();
        $this->getJson('/admin/data/role-matrix?filters[role_ids][]='.$role->id)->assertOk()->assertJsonPath('data.0.role_'.$role->id, 'Granted');
        $this->withSession(['locale' => 'id'])->getJson('/admin/data/permissions?filters[module]=users')->assertJsonPath('data.0.module', 'Pengguna');
    }

    public function test_ajax_csrf_rejection_is_419_and_does_not_write(): void
    {
        $this->actingAs($this->user());
        $this->app['env'] = 'local';
        $this->withSession(['locale' => 'en'])->postJson('/admin/users', $this->data())->assertStatus(419)
            ->assertJsonPath('message', 'Your session or security token has expired. Refresh the page before trying again.')
            ->assertJsonMissingPath('trace');
        $this->assertDatabaseMissing('users', ['email' => 'ajax-staff@example.test']);
    }

    public function test_data_rows_do_not_serialize_credentials_and_escape_action_markup(): void
    {
        $actor = $this->user('super_admin', ['name' => '<script>alert(1)</script>']);
        $this->actingAs($actor);
        $result = $this->getJson('/admin/data/users')->assertOk();
        $row = collect($result->json('data'))->firstWhere('id', $actor->id);
        foreach (['password', 'remember_token', 'email_verified_at'] as $field) {
            $this->assertArrayNotHasKey($field, $row);
        }
        $this->assertStringNotContainsString('<script>', $row['actions']);
        $this->assertSame('<script>alert(1)</script>', $row['name']); // JSON is rendered through DataTables' text renderer.
    }

    public function test_form_fragments_keep_initial_multiple_selections_and_require_policy_access(): void
    {
        $actor = $this->user();
        $staff = $this->user('basecamp_staff');
        $camp = Basecamp::factory()->create();
        $this->assign($staff, $camp);
        $response = $this->actingAs($actor)->withHeaders(['X-Admin-Fragment' => 'form'])->getJson('/admin/users/'.$staff->id.'/edit');
        $response->assertOk()->assertDontSee('<!DOCTYPE html>', false)->assertSee('name="roles[]"', false)
            ->assertSee('name="basecamps[]"', false)->assertSee('data-admin-select', false)->assertDontSee('data-select2=', false)->assertSee('selected', false)
            ->assertSee($camp->name)->assertDontSee('admin-ui-config');
        $role = Role::where('name', 'basecamp_staff')->firstOrFail();
        $this->getJson('/admin/roles/'.$role->id.'/edit')->assertOk()->assertSee('name="permissions[]"', false);
    }

    public function test_multiple_valid_selections_are_saved_but_foreign_scope_ids_are_denied(): void
    {
        $actor = $this->user();
        $camp = Basecamp::factory()->create();
        $second = Basecamp::factory()->create();
        $roles = Role::whereIn('name', ['basecamp_staff', 'hiker'])->pluck('id')->all();
        $result = $this->actingAs($actor)->postJson('/admin/users', $this->data(['roles' => $roles, 'basecamps' => [$camp->id, $second->id]]))->assertCreated();
        $user = User::findOrFail($result->json('data.id'));
        $this->assertSame(2, $user->roles()->count());
        $this->assertSame(2, $user->basecampAssignments()->count());
        $admin = $this->user('basecamp_admin');
        $this->assign($admin, $camp);
        $this->actingAs($admin)->withSession(['password_hash_web' => $admin->password])->postJson('/admin/users', $this->data([
            'email' => 'foreign@example.test', 'roles' => [Role::where('name', 'basecamp_staff')->value('id')], 'basecamps' => [$second->id],
        ]))->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'foreign@example.test']);
        $this->postJson('/admin/users', $this->data(['roles' => [$actor->roles()->first()->id], 'email' => 'super-escalation@example.test']))->assertForbidden();
    }

    public function test_role_and_permission_tables_return_bounded_server_results(): void
    {
        $this->actingAs($this->user());
        $this->getJson('/admin/data/roles?order[0][column]=3&order[0][dir]=desc&length=10')->assertOk()->assertJsonPath('recordsTotal', Role::count());
        $this->getJson('/admin/data/permissions?length=10&start=10')->assertOk()->assertJsonCount(10, 'data');
        $this->getJson('/admin/options/roles?q=super')->assertOk()->assertJsonCount(1, 'results');
        $this->getJson('/admin/options/roles?page=0')->assertUnprocessable();
        $this->getJson('/admin/data/users?draw=%3Cscript%3E')->assertUnprocessable();
    }

    public function test_mountain_assignment_without_mountain_role_does_not_expand_table_scope(): void
    {
        $admin = $this->user('basecamp_admin');
        $staff = $this->user('basecamp_staff');
        $camp = Basecamp::factory()->create();
        $this->assign($admin, $camp);
        $this->assign($staff, $camp);
        UserMountain::create(['user_id' => $admin->id, 'mountain_id' => $camp->mountain_id, 'is_active' => true]);
        UserMountain::create(['user_id' => $staff->id, 'mountain_id' => $camp->mountain_id, 'is_active' => false, 'revoked_at' => now()]);
        $this->actingAs($admin)->getJson('/admin/data/mountain-assignments')->assertOk()->assertJsonPath('recordsTotal', 0);
    }
}
