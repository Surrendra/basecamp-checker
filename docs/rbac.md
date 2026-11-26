# Role-based access control

Phase 3 reuses `roles`, `permissions`, `user_roles`, and `role_permissions`. Users and
roles now have `is_active` flags. Effective grants are the union of active roles;
role checks and permission checks issue current queries rather than trusting session
claims or previously loaded relations. Roles are global, while resource access is
separately limited by assignments. Per-basecamp role differences are not supported.

## Roles and permissions

System roles are `super_admin`, `mountain_admin`, `basecamp_admin`, `basecamp_staff`,
and `hiker`. Permission names use `module.action`; `PermissionCatalog` defines the
new catalog. AuthorizationSeeder preserves legacy Phase 2 permission names and custom
grants, creates missing definitions idempotently, and adds baseline role grants using
`syncWithoutDetaching`. Re-running it intentionally restores baseline grants; review
that behavior if administrators have removed baseline grants through the dashboard.

All administrative roles receive `dashboard.view`. Mountain and basecamp admins also
receive user management and staff assignment permissions. Basecamp admins include
staff/hiker baseline grants, and mountain admins include basecamp-admin baseline grants,
so default lower-role delegation is usable. These grants alone never confer scope.
New operation permissions are catalog entries only: reservation, inspection, sanction,
and other future workflows are not implemented or enabled in navigation.

`User::hasRole`, `isSuperAdmin`, and `hasPermission` provide reusable checks. The provider
registers explicit Gates for known Phase 3 permission names. The active `super_admin`
exception is implemented inside permission and scope checks, not in an unrestricted
`Gate::before` callback. It therefore does not bypass UserPolicy/RolePolicy invariants,
self-assignment protection, or last-super-admin safeguards. MountainPolicy/BasecampPolicy
combine permission checks with scope for resource access. Future resource controllers
must use these policies and scoped queries together.

## Delegation boundaries

Only super administrators may create/update global roles and assign existing permissions
to them. All five system role names and enabled status are protected. Custom roles can
be disabled; destructive role deletion is deliberately absent. The permission catalog
is read-only and has no create endpoint. Custom roles add permissions but do not invent
new scope inheritance rules: combine with the appropriate system scope role.

Scoped administrators may manage fully contained accounts below their own rank:
mountain admins can manage basecamp admins/staff/hikers; basecamp admins can manage
staff/hikers. They cannot manage themselves, peers, mountain admins, super admins,
accounts holding unknown/custom roles, or accounts with grants beyond their own.
Every assigned role's permissions must be a subset of the actor's effective grants.
This prevents taking over a stronger account through password or profile changes.

An existing target must have assignment history in the actor's current scope and no
basecamp history outside it, with no active mountain assignment. This conservative
full-containment rule avoids exposing an account shared with another administrator.
Super administrators handle cross-scope, unassigned, and hiker-only accounts. Creating
an unassigned hiker account is possible, but it remains globally managed by super admins.
Newly assigned mountains always require super-admin management because mountain admins
cannot manage peer mountain-admin accounts.

User profile writes require users.create/update; assignment differences additionally
require basecamp_staff.assign/revoke. Dedicated assignment routes independently enforce
those permissions and resource/target scope. Account deactivation uses users.delete
and preserves references. Self role changes and dedicated self-assignment changes are
denied. Role rows are locked in a consistent order in every access mutation transaction;
permission checks are repeated against refreshed actors and targets after taking locks.
Removing/deactivating the last active super administrator is rejected atomically. The
first-admin command follows the same lock convention. Direct SQL/Eloquent calls outside
these services bypass workflow safeguards and must not be used for access writes.

## Audit trail

AccessManager writes user creation/profile/status changes, individual role grants/removals,
role changes, individual permission grants/removals, and assignment grants/revocations
inside the same transaction as the write. AuditWriter uses the existing append-only
AuditLog model. Scalar access IDs, active state, profile-change and password-change
booleans extend the strict AuditValues allowlist. Audit payloads contain no names,
emails, passwords/hashes, reset tokens, session identifiers, or arbitrary request data.
Actor, controlled action, subject table/ID, and occurrence time identify each event.
Audit history is available through the model/database; an audit viewer is deferred.

## Phase 4 master data

Mountain/basecamp CRUD now uses the existing granular permissions plus scope; legacy
`*.manage` grants are not implicitly converted and baseline role grants are unchanged.
Activation requires update permission; deactivation uses delete permission without
physical deletion. See [Phase 4 report](phase-4-report.md) for the complete matrix,
creation boundaries, immutable basecamp parents, and verification.

## Phase 5 trail administration

Trails use `trails.view/create/update/delete` (delete means deactivation only).
Quotas and closures use `trail_quotas.view/create/update` and
`trail_closures.view/create/update`. Legacy `trails.manage` is not converted.
`basecamp:register-trail-permissions` registers definitions without altering role
grants. See [Phase 5 report](phase-5-report.md) for the action matrix, rollout command,
locking convention and current MariaDB verification limitation.

## Phase 6 reservation administration

Reservations now use scoped `reservations.view/create/update/confirm/cancel` policies.
The new confirm definition is registered without granting it to non-super roles;
legacy reservations.manage does not imply it or other granular actions. Creation/editing
is draft-only, with atomic confirmation and pre-departure cancellation. Profile reuse
and availability context are limited by accessible basecamps. See the
[Phase 6 report](phase-6-report.md) for the complete action matrix and rollout command.
