<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Basecamp;
use App\Models\Mountain;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserBasecamp;
use App\Models\UserMountain;
use App\Services\Authorization\AccessScopeService;
use App\Services\Authorization\PermissionCatalog;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/** Opt-in, dedicated MariaDB only, no schema reset and transaction rollback per test. */
class AdministrativeAccessTest extends TestCase
{
    private bool $started = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('BASECAMP_RUN_AUTH_TESTS') !== '1') {
            $this->markTestSkipped('Set BASECAMP_RUN_AUTH_TESTS=1 with DB_DATABASE=basecamp_checker_phase3_test after migrating that isolated database.');
        }
        if (config('database.connections.'.config('database.default').'.database') !== 'basecamp_checker_phase3_test') {
            throw new \LogicException('Authentication tests require the isolated basecamp_checker_phase3_test database.');
        }
        if (DB::connection()->getDatabaseName() !== 'basecamp_checker_phase3_test'
            || DB::selectOne('SELECT DATABASE() AS name')->name !== 'basecamp_checker_phase3_test') {
            throw new \LogicException('The live connection must resolve to the isolated test database.');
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

    private function user(string $role, array $extra = []): User
    {
        $user = User::factory()->create($extra + ['password' => 'correct-password-123', 'is_active' => true]);
        $user->roles()->attach(Role::where('name', $role)->firstOrFail());

        return $user;
    }

    private function assign(User $user, Basecamp $camp): UserBasecamp
    {
        return UserBasecamp::create(['user_id' => $user->id, 'basecamp_id' => $camp->id, 'is_active' => true, 'assigned_at' => now()]);
    }

    private function data(string $role, array $extra = []): array
    {
        return $extra + ['name' => 'Fictional New Staff', 'email' => 'new@example.test', 'password' => 'strong-password-123', 'password_confirmation' => 'strong-password-123',
            'is_active' => true, 'roles' => [Role::where('name', $role)->value('id')], 'mountains' => [], 'basecamps' => []];
    }

    public function test_valid_login_regenerates_session_and_logout_invalidates_it(): void
    {
        $user = $this->user('super_admin');
        $this->get('/login')->assertOk();
        $old = session()->getId();
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password-123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($old, session()->getId());
        $this->get('/dashboard')->assertOk();
        $token = session()->token();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNotSame($token, session()->token());
    }

    public function test_invalid_login_and_inactive_user_are_rejected(): void
    {
        $user = $this->user('super_admin', ['is_active' => false]);
        foreach (['wrong', 'correct-password-123'] as $password) {
            $this->post('/login', ['email' => $user->email, 'password' => $password])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_login_rate_limit_blocks_correct_credentials_after_five_failures(): void
    {
        $user = $this->user('super_admin');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guest_routes_are_protected(): void
    {
        foreach (['/dashboard', '/admin/users', '/admin/roles', '/admin/permissions', '/admin/staff-assignments'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_active_session_loses_access_when_account_is_disabled(): void
    {
        $user = $this->user('super_admin');
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $user->update(['is_active' => false]);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_password_reset_is_generic_and_uses_hashed_single_use_tokens(): void
    {
        Notification::fake();
        $user = $this->user('super_admin');
        $this->post('/forgot-password', ['email' => 'absent@example.test'])->assertSessionHas('status');
        $generic = session('status');
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status', $generic);
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });
        $this->assertNotSame($token, DB::table('password_reset_tokens')->where('email', $user->email)->value('token'));
        $this->get('/reset-password/'.$token.'?email='.urlencode($user->email))->assertOk();
        $payload = ['token' => $token, 'email' => $user->email, 'password' => 'changed-password-123', 'password_confirmation' => 'changed-password-123'];
        $this->post('/reset-password', $payload)->assertRedirect('/login');
        $this->assertTrue(Hash::check('changed-password-123', $user->fresh()->password));
        $this->post('/reset-password', $payload)->assertSessionHasErrors('email');
    }

    public function test_inactive_reset_request_does_not_send_notification(): void
    {
        Notification::fake();
        $user = $this->user('super_admin', ['is_active' => false]);
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertNothingSent();
    }

    public function test_expired_and_invalid_reset_tokens_are_rejected(): void
    {
        $user = $this->user('super_admin');
        $token = Password::createToken($user);
        DB::table('password_reset_tokens')->where('email', $user->email)->update(['created_at' => now()->subMinutes(61)]);
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('correct-password-123', $user->fresh()->password));
    }

    public function test_permissions_multiple_roles_disabled_roles_and_super_exception(): void
    {
        $user = $this->user('hiker');
        $this->assertFalse($user->hasPermission('users.view'));
        $staff = Role::where('name', 'basecamp_staff')->firstOrFail();
        $user->roles()->attach($staff);
        $this->assertTrue($user->hasPermission('dashboard.view'));
        $this->assertTrue($user->hasPermission('profile.manage'));
        $staff->update(['is_active' => false]);
        $this->assertFalse($user->hasPermission('dashboard.view'));
        $super = $this->user('super_admin');
        $this->assertTrue(Gate::forUser($super)->allows('users.delete'));
        $super->update(['is_active' => false]);
        $this->assertFalse(Gate::forUser($super)->allows('users.delete'));
    }

    public function test_hiker_cannot_access_dashboard_even_with_a_dashboard_grant_or_assignment(): void
    {
        $hiker = $this->user('hiker');
        $hiker->roles()->first()->permissions()->attach(Permission::where('name', 'dashboard.view')->first());
        $this->assign($hiker, Basecamp::factory()->create());
        $this->actingAs($hiker)->get('/dashboard')->assertForbidden();
        $this->assertSame([], app(AccessScopeService::class)->accessibleBasecampIds($hiker));
    }

    public function test_mountain_scope_inherits_new_basecamps_and_rejects_unrelated_resources(): void
    {
        $admin = $this->user('mountain_admin');
        $camp = Basecamp::factory()->create();
        $other = Basecamp::factory()->create();
        $assignment = UserMountain::create(['user_id' => $admin->id, 'mountain_id' => $camp->mountain_id, 'is_active' => true]);
        $scope = app(AccessScopeService::class);
        $this->assertTrue($scope->canAccessMountain($admin, $camp->mountain_id));
        $this->assertFalse($scope->canAccessMountain($admin, $other->mountain_id));
        $this->assertTrue($scope->canAccessBasecamp($admin, $camp->id));
        $this->assertFalse($scope->canAccessBasecamp($admin, $other->id));
        $new = Basecamp::factory()->create(['mountain_id' => $camp->mountain_id]);
        $this->assertTrue($scope->canAccessBasecamp($admin, $new->id));
        $assignment->update(['revoked_at' => now()]);
        $this->assertFalse($scope->canAccessBasecamp($admin, $camp->id));
    }

    public function test_basecamp_scope_requires_role_active_assignment_and_permission(): void
    {
        $admin = $this->user('basecamp_admin');
        $camp = Basecamp::factory()->create();
        $other = Basecamp::factory()->create();
        $assignment = $this->assign($admin, $camp);
        $scope = app(AccessScopeService::class);
        $this->assertTrue($scope->canAccessBasecamp($admin, $camp->id));
        $this->assertFalse($scope->canAccessBasecamp($admin, $other->id));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $camp));
        $admin->roles()->first()->permissions()->attach(Permission::where('name', 'basecamps.update')->first());
        $this->assertTrue(Gate::forUser($admin)->allows('update', $camp));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $other));
        $assignment->update(['is_active' => false]);
        $this->assertFalse($scope->canAccessBasecamp($admin, $camp->id));
    }

    public function test_staff_dashboard_counts_are_scoped_and_management_denied(): void
    {
        $staff = $this->user('basecamp_staff');
        $camp = Basecamp::factory()->create();
        Basecamp::factory()->create();
        $this->assign($staff, $camp);
        $this->actingAs($staff)->get('/dashboard')->assertOk()->assertViewHas('mountainCount', 1)->assertViewHas('basecampCount', 1);
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
    }

    public function test_super_administrator_can_render_every_management_screen(): void
    {
        $super = $this->user('super_admin');
        $staff = $this->user('basecamp_staff');
        $this->assign($staff, Basecamp::factory()->create());
        $this->actingAs($super);
        foreach (['/dashboard', '/admin/users', '/admin/users/create', '/admin/users/'.$staff->id.'/edit', '/admin/roles', '/admin/roles/create', '/admin/roles/'.Role::first()->id.'/edit', '/admin/permissions', '/admin/staff-assignments'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_user_creation_update_assignment_and_deactivation_are_audited(): void
    {
        $super = $this->user('super_admin');
        $camp = Basecamp::factory()->create();
        $data = $this->data('basecamp_staff', ['basecamps' => [$camp->id]]);
        $this->actingAs($super)->post('/admin/users', $data)->assertRedirect('/admin/users');
        $staff = User::where('email', $data['email'])->firstOrFail();
        $this->assertTrue($staff->hasRole('basecamp_staff'));
        $this->assertTrue(Hash::check($data['password'], $staff->password));
        $this->assertTrue(app(AccessScopeService::class)->canAccessBasecamp($staff, $camp->id));
        $data['name'] = 'Updated Fictional Staff';
        $data['password'] = null;
        $this->put('/admin/users/'.$staff->id, $data)->assertRedirect('/admin/users');
        $this->assertSame($data['name'], $staff->fresh()->name);
        $this->delete('/admin/users/'.$staff->id)->assertRedirect('/admin/users');
        $this->assertFalse($staff->fresh()->is_active);
        $this->assertTrue(AuditLog::where('action', 'user.created')->exists());
        $this->assertTrue(AuditLog::where('action', 'assignment.granted')->exists());
        foreach (AuditLog::all() as $audit) {
            $this->assertArrayNotHasKey('email', $audit->new_values ?? []);
            $this->assertArrayNotHasKey('password', $audit->new_values ?? []);
        }
    }

    public function test_last_super_cannot_be_deactivated_or_demoted_and_self_role_changes_are_denied(): void
    {
        $super = $this->user('super_admin');
        $this->actingAs($super)->delete('/admin/users/'.$super->id)->assertSessionHasErrors('is_active');
        $this->put('/admin/users/'.$super->id, $this->data('hiker', ['email' => $super->email]))->assertSessionHasErrors('roles');
        $this->assertTrue($super->fresh()->isSuperAdmin());
        $this->put('/admin/users/'.$super->id, $this->data('super_admin', ['email' => $super->email, 'is_active' => false]))->assertSessionHasErrors('is_active');
    }

    public function test_another_super_can_be_deactivated_when_one_remains(): void
    {
        $super = $this->user('super_admin');
        $other = $this->user('super_admin');
        $this->actingAs($super)->delete('/admin/users/'.$other->id)->assertRedirect('/admin/users');
        $this->assertFalse($other->fresh()->is_active);
    }

    public function test_scoped_admin_cannot_assign_super_role_or_outside_scope(): void
    {
        $admin = $this->user('mountain_admin');
        $camp = Basecamp::factory()->create();
        $other = Basecamp::factory()->create();
        UserMountain::create(['user_id' => $admin->id, 'mountain_id' => $camp->mountain_id, 'is_active' => true]);
        $this->actingAs($admin)->post('/admin/users', $this->data('super_admin'))->assertForbidden();
        $this->post('/admin/users', $this->data('basecamp_staff', ['basecamps' => [$other->id]]))->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
        $this->post('/admin/roles', ['name' => 'power', 'label' => 'Power', 'is_active' => true, 'permissions' => []])->assertForbidden();
    }

    public function test_scoped_admin_can_create_lower_staff_with_only_delegable_grants(): void
    {
        $admin = $this->user('mountain_admin');
        $camp = Basecamp::factory()->create();
        UserMountain::create(['user_id' => $admin->id, 'mountain_id' => $camp->mountain_id, 'is_active' => true]);
        // Baseline hierarchy is delegable; explicit additional grants must also be a subset.
        $staff = Role::where('name', 'basecamp_staff')->firstOrFail();
        $admin->roles()->first()->permissions()->syncWithoutDetaching($staff->permissions()->pluck('permissions.id'));
        $this->actingAs($admin)->post('/admin/users', $this->data('basecamp_staff', ['basecamps' => [$camp->id]]))->assertRedirect('/admin/users');
    }

    public function test_user_idor_and_partial_overlap_account_are_rejected(): void
    {
        $admin = $this->user('basecamp_admin');
        $camp = Basecamp::factory()->create();
        $outside = Basecamp::factory()->create();
        $this->assign($admin, $camp);
        $staff = $this->user('basecamp_staff');
        $this->assign($staff, $camp);
        $this->assign($staff, $outside);
        $this->actingAs($admin)->get('/admin/users/'.$staff->id.'/edit')->assertForbidden();
        $this->delete('/admin/users/'.$staff->id)->assertForbidden();
        $this->get('/admin/users')->assertOk()->assertDontSee($staff->email);
    }

    public function test_assignment_add_revoke_and_reactivate_preserves_history(): void
    {
        $super = $this->user('super_admin');
        $staff = $this->user('basecamp_staff');
        $camp = Basecamp::factory()->create();
        $data = ['user_id' => $staff->id, 'type' => 'basecamp', 'resource_id' => $camp->id];
        $this->actingAs($super)->post('/admin/staff-assignments', $data)->assertSessionHasNoErrors();
        $row = UserBasecamp::where('user_id', $staff->id)->firstOrFail();
        $this->post('/admin/staff-assignments', $data)->assertSessionHasErrors('resource_id');
        $this->delete('/admin/staff-assignments/basecamp/'.$row->id)->assertSessionHasNoErrors();
        $this->assertFalse($row->fresh()->is_active);
        $this->post('/admin/staff-assignments', $data)->assertSessionHasNoErrors();
        $this->assertTrue($row->fresh()->is_active);
        $this->assertSame(1, UserBasecamp::where('user_id', $staff->id)->count());
        $this->assertSame(3, AuditLog::where('subject_table', 'user_basecamps')->where('subject_id', $row->id)->count());
    }

    public function test_assignment_cannot_escalate_or_escape_scope(): void
    {
        $admin = $this->user('basecamp_admin');
        $staff = $this->user('basecamp_staff');
        $camp = Basecamp::factory()->create();
        $outside = Basecamp::factory()->create();
        $this->assign($admin, $camp);
        $this->assign($staff, $camp);
        $this->actingAs($admin)->post('/admin/staff-assignments', ['user_id' => $staff->id, 'type' => 'basecamp', 'resource_id' => $outside->id])->assertForbidden();
        $this->post('/admin/staff-assignments', ['user_id' => $admin->id, 'type' => 'mountain', 'resource_id' => $camp->mountain_id])->assertForbidden();
    }

    public function test_role_permissions_and_catalog_are_managed_only_by_super_admin(): void
    {
        $super = $this->user('super_admin');
        $permission = Permission::where('name', 'reports.view')->firstOrFail();
        $this->actingAs($super)->post('/admin/roles', ['name' => 'report_reader', 'label' => 'Report reader', 'is_active' => true, 'permissions' => [$permission->id]])->assertRedirect('/admin/roles');
        $role = Role::where('name', 'report_reader')->firstOrFail();
        $this->assertTrue($role->permissions->contains($permission));
        $this->put('/admin/roles/'.$role->id, ['name' => $role->name, 'label' => $role->label, 'is_active' => false, 'permissions' => []])->assertRedirect('/admin/roles');
        $this->assertFalse($role->fresh()->is_active);
        $this->assertSame(0, $role->permissions()->count());
        $this->assertTrue(AuditLog::where('action', 'role.permission_revoked')->exists());
        $this->post('/admin/permissions', ['name' => 'evil.execute'])->assertMethodNotAllowed();
    }

    public function test_system_role_cannot_be_renamed_or_disabled(): void
    {
        $super = $this->user('super_admin');
        $role = Role::where('name', 'super_admin')->firstOrFail();
        $this->actingAs($super)->put('/admin/roles/'.$role->id, ['name' => 'renamed', 'label' => 'Renamed', 'is_active' => false, 'permissions' => []])->assertSessionHasErrors('name');
        $this->assertTrue($role->fresh()->is_active);
        $this->assertSame('super_admin', $role->fresh()->name);
    }

    public function test_seeder_is_idempotent_and_preserves_legacy_and_custom_grants(): void
    {
        $before = Permission::count();
        $role = Role::where('name', 'basecamp_staff')->firstOrFail();
        $extra = Permission::where('name', 'reports.view')->firstOrFail();
        $role->permissions()->attach($extra);
        $this->seed(AuthorizationSeeder::class);
        $this->assertSame($before, Permission::count());
        $this->assertTrue($role->permissions()->whereKey($extra->id)->exists());
        $this->assertDatabaseHas('permissions', ['name' => 'attendance.manage']);
        foreach (PermissionCatalog::names() as $name) {
            $this->assertDatabaseHas('permissions', ['name' => $name]);
        }
    }

    public function test_login_session_created_before_dashboard_is_rejected_after_password_change(): void
    {
        $user = $this->user('super_admin');
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password-123'])->assertRedirect('/dashboard');
        $user->update(['password' => 'replacement-password-123']);
        // A fresh request reloads the session user from storage, as a real browser request does.
        $this->app['auth']->forgetGuards();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_disabled_assignment_and_role_take_effect_in_existing_session(): void
    {
        $user = $this->user('basecamp_staff');
        $camp = Basecamp::factory()->create();
        $row = $this->assign($user, $camp);
        $this->actingAs($user)->get('/dashboard')->assertViewHas('basecampCount', 1);
        $row->update(['is_active' => false]);
        $this->get('/dashboard')->assertViewHas('basecampCount', 0);
        $user->roles()->first()->update(['is_active' => false]);
        $this->get('/dashboard')->assertForbidden();
    }

    public function test_super_scope_does_not_depend_on_explicit_permission_pivot(): void
    {
        $user = $this->user('super_admin');
        Basecamp::factory()->create();
        $user->roles()->first()->permissions()->detach();
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertViewHas('basecampCount', 1);
    }

    public function test_scoped_manager_cannot_reset_or_assign_account_with_excess_grants(): void
    {
        $admin = $this->user('basecamp_admin');
        $staff = $this->user('basecamp_staff');
        $camp = Basecamp::factory()->create();
        $this->assign($admin, $camp);
        $this->assign($staff, $camp);
        $staff->roles()->first()->permissions()->attach(Permission::where('name', 'roles.update')->first());
        $this->actingAs($admin)->get('/admin/users/'.$staff->id.'/edit')->assertForbidden();
        $this->post('/admin/staff-assignments', ['user_id' => $staff->id, 'type' => 'basecamp', 'resource_id' => $camp->id])->assertForbidden();
    }

    public function test_scoped_assignment_history_remains_visible_after_last_revocation(): void
    {
        $admin = $this->user('basecamp_admin');
        $staff = $this->user('basecamp_staff');
        $camp = Basecamp::factory()->create();
        $this->assign($admin, $camp);
        $row = $this->assign($staff, $camp);
        $this->actingAs($admin)->delete('/admin/staff-assignments/basecamp/'.$row->id)->assertSessionHasNoErrors();
        $this->get('/admin/staff-assignments')->assertOk()->assertSee($staff->name)->assertSee(__('assignments.revoked'));
    }

    public function test_mountain_assignments_can_be_added_revoked_and_audited(): void
    {
        $super = $this->user('super_admin');
        $manager = $this->user('mountain_admin');
        $mountain = Mountain::factory()->create();
        $this->actingAs($super)->post('/admin/staff-assignments', ['user_id' => $manager->id, 'type' => 'mountain', 'resource_id' => $mountain->id])->assertSessionHasNoErrors();
        $row = UserMountain::where('user_id', $manager->id)->firstOrFail();
        $this->assertTrue(app(AccessScopeService::class)->canAccessMountain($manager, $mountain->id));
        $this->delete('/admin/staff-assignments/mountain/'.$row->id)->assertSessionHasNoErrors();
        $this->assertFalse(app(AccessScopeService::class)->canAccessMountain($manager, $mountain->id));
        $this->assertDatabaseHas('audit_logs', ['action' => 'assignment.revoked', 'subject_table' => 'user_mountains', 'subject_id' => $row->id]);
    }

    public function test_user_listing_search_filters_and_validation(): void
    {
        $super = $this->user('super_admin');
        $staff = $this->user('basecamp_staff', ['is_active' => false]);
        $this->actingAs($super)->get('/admin/users?'.http_build_query(['search' => $staff->email, 'status' => 'inactive', 'role' => Role::where('name', 'basecamp_staff')->value('id'), 'sort' => 'email', 'direction' => 'desc']))->assertOk()->assertSee($staff->email)->assertViewHas('users', fn ($users) => $users->total() === 1);
        $this->getJson('/admin/users?sort=untrusted')->assertUnprocessable();
    }

    public function test_validation_failure_writes_no_user_or_audit(): void
    {
        $super = $this->user('super_admin');
        $before = AuditLog::count();
        $this->actingAs($super)->post('/admin/users', $this->data('basecamp_staff', ['password_confirmation' => 'mismatch']))->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
        $this->assertSame($before, AuditLog::count());
    }

    public function test_password_change_invalidates_a_session_before_first_dashboard_visit(): void
    {
        $user = $this->user('super_admin');
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password-123'])->assertRedirect('/dashboard');
        $user->update(['password' => 'replacement-password-123']);
        $this->app['auth']->guard('web')->forgetUser();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_administrative_views_are_translated_in_both_languages(): void
    {
        $super = $this->user('super_admin');
        $staff = $this->user('basecamp_staff');
        $this->assign($staff, Basecamp::factory()->create());
        foreach (['id', 'en'] as $locale) {
            foreach (['/dashboard', '/admin/users', '/admin/users/create', '/admin/users/'.$staff->id.'/edit',
                '/admin/roles', '/admin/roles/create', '/admin/roles/'.Role::first()->id.'/edit',
                '/admin/permissions', '/admin/staff-assignments'] as $path) {
                $response = $this->actingAs($super)->withSession(['locale' => $locale])->get($path);
                $response->assertOk()->assertSee('lang="'.$locale.'"', false);
                $response->assertDontSee('navigation.dashboard')->assertDontSee('common.saving');
                $this->assertStringNotContainsString("__('", $response->getContent());
            }
        }
    }

    public function test_localized_login_error_and_user_flash_preserve_business_behavior(): void
    {
        $super = $this->user('super_admin');
        $this->withSession(['locale' => 'id'])->post('/login', [
            'email' => $super->email, 'password' => 'wrong',
        ])->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak valid.']);
        $camp = Basecamp::factory()->create();
        $this->actingAs($super)->post('/admin/users', $this->data('basecamp_staff', ['basecamps' => [$camp->id]]))
            ->assertSessionHas('status', 'Pengguna berhasil dibuat.');
    }

    public function test_language_preference_survives_secure_authentication_session_replacement(): void
    {
        $user = $this->user('super_admin');
        $this->withSession(['locale' => 'en'])->post('/login', [
            'email' => $user->email, 'password' => 'correct-password-123',
        ])->assertRedirect('/dashboard')->assertSessionHas('locale', 'en');
        $this->post('/logout')->assertRedirect('/login')->assertSessionHas('locale', 'en');
        $this->assertGuest();
        $this->get('/login')->assertSee('lang="en"', false);
    }
}
