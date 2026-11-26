<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Authorization\PermissionCatalog;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthorizationFoundationTest extends TestCase
{
    public function test_inactive_users_are_denied_without_database_queries(): void
    {
        $user = new User(['is_active' => false]);
        $this->assertFalse($user->hasRole('super_admin'));
        foreach (PermissionCatalog::names() as $permission) {
            $this->assertFalse(Gate::forUser($user)->allows($permission));
        }
    }

    public function test_auth_forms_and_guest_protection_render_without_database(): void
    {
        $this->withoutVite();
        foreach (['/login', '/forgot-password', '/reset-password/example'] as $path) {
            $this->get($path)->assertOk();
        }
        foreach (['/dashboard', '/admin/users', '/admin/roles', '/admin/permissions', '/admin/staff-assignments'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_audit_allows_scalar_access_ids_but_rejects_personal_data_and_secrets(): void
    {
        $audit = new AuditLog(['new_values' => ['role_id' => 2, 'is_active' => true, 'password_changed' => true]]);
        $this->assertSame(2, $audit->new_values['role_id']);
        foreach (['password', 'email', 'name', 'remember_token', 'session', 'reset_token'] as $key) {
            try {
                new AuditLog(['new_values' => [$key => 'secret']]);
                $this->fail('Unsafe audit payload accepted');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_session_post_routes_require_csrf_tokens(): void
    {
        $this->app['env'] = 'local';
        $this->post('/login', ['email' => 'fictional@example.test', 'password' => 'example-password'])->assertStatus(419);
        $this->post('/forgot-password', ['email' => 'fictional@example.test'])->assertStatus(419);
    }
}
