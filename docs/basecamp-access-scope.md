# Mountain and basecamp access scope

`AccessScopeService` is the reusable query boundary. It supplies scoped mountain,
basecamp, and manageable-user queries, accessible ID lists, and boolean access checks.
Resource authorization requires both an effective permission and the corresponding
scope; client-supplied IDs are checked against the actor's scoped resources.

| Active role | Mountain visibility | Basecamp visibility |
| --- | --- | --- |
| super_admin | All | All |
| mountain_admin | Explicit active mountain assignments | All child basecamps of assigned mountains |
| basecamp_admin / basecamp_staff | Parents of assigned basecamps (visibility only) | Explicit active basecamp assignments |
| hiker | None | None |

Mountain administration requires an explicit mountain assignment; seeing a mountain
through a basecamp does not authorize changing the mountain or assigning its staff.
Scope is the union of eligible active system roles. An active assignment must have
`is_active=true` and `revoked_at IS NULL`. Inactive users and disabled roles lose access
on the next request; assignment revocation removes scope immediately. Existing sessions
do not cache scope. A user with permissions but no assignments gets zero scoped counts.
Super-admin scope is independent of explicit permission pivots.

Inheritance is computed with subqueries on `basecamps.mountain_id`, not by copying
basecamp assignments. New basecamps automatically enter the assigned mountain admin's
scope. Unrelated basecamps remain inaccessible, even if a submitted resource ID exists.
Scoped user management requires full target containment and lower authority; see rbac.md.

## Incremental schema

`2026_11_23_000009_add_administrative_access_scope.php`:

- Adds active-state flags to existing users and roles (default true for compatibility).
- Adds nullable assigned/revoked timestamps and an active flag to user_basecamps.
- Adds user_mountains with user/mountain/assigner foreign keys, timestamps, active state,
  and a unique user/mountain pair. Parent deletion remains RESTRICT.

User, Mountain, and Basecamp relationships expose assignment metadata. UserMountain has
an associated factory. Existing basecamp pair uniqueness remains intact. Revocation
updates the assignment state rather than deleting it. Reactivation reuses the unique
row and replaces its current assignment timestamp; append-only audit events retain
the complete grant/revoke sequence. Legacy assignments may have null assigned_at and
are shown as legacy records. No previous Phase 2 migration was rewritten.

## Safe validation

Development connectivity and migration status were checked before changes. The additive
migration was reviewed using `migrate --pretend`, exercised on a separate database, and
then applied to DBngin; AuthorizationSeeder was applied separately. `.env` was preserved.
No schema reset was performed.

Default tests never connect to a database. For Phase 3 integration checks, provision a
**separate** MariaDB database named `basecamp_checker_phase3_test` on your local server,
with suitable test-only credentials where available, then run from apps/backend:

```sh
DB_DATABASE=basecamp_checker_phase3_test php artisan migrate --force
BASECAMP_RUN_AUTH_TESTS=1 DB_CONNECTION=mariadb DB_DATABASE=basecamp_checker_phase3_test php artisan test --filter=AdministrativeAccessTest
```

The test suite checks both configured and live database identity and refuses every other database name and rolls back every test transaction.
It does not run migrations or use RefreshDatabase. Migration setup is explicit and
non-destructive. Phase 2 BASECAMP_RUN_DB_TESTS remains separately opt-in; it can also be
run with DB_DATABASE pointing at the migrated test database. Never run destructive test
traits or schema reset commands against the developer database.

For the complete suite, including existing MariaDB-specific Phase 2 checks:

```sh
BASECAMP_RUN_AUTH_TESTS=1 BASECAMP_RUN_DB_TESTS=1 DB_CONNECTION=mariadb DB_DATABASE=basecamp_checker_phase3_test php artisan test
```

This process-only driver override is needed if the existing development configuration
uses Laravel's mysql driver for the MariaDB server. Do not rewrite `.env` for tests.

## Phase 4 master-data status and ownership

Master-data lists, details, forms and AJAX endpoints now apply these scope queries.
Inactive mountain/basecamp status does not revoke assignment scope or hide records
from authorized administration. Basecamp creation requires explicit mountain-management
scope; parent visibility through a basecamp is insufficient. Basecamp parent transfers
are unavailable, including for super administrators. See the
[Phase 4 report](phase-4-report.md) for policies and future operational-status boundaries.

## Phase 5 trail ownership

Trail queries intersect `hiking_trails.basecamp_id` with accessible basecamps;
quota/closure queries intersect `hiking_trail_id` with those trails. The same
boundary protects lists, related detail sections, forms, AJAX totals and Select2.
Writes refresh scope and action permission under the existing ordered role locks.
Parent identities remain immutable. See [Phase 5 report](phase-5-report.md).

## Phase 6 reservation and hiker boundaries

Reservation queries are constrained by accessible basecamp IDs. Trail selections must
belong to the submitted scoped basecamp. Parent basecamp stays fixed on draft updates.
Non-super hiker options/reuse include only profiles already linked to reservations in
accessible basecamps; editor options expose only name/ID and optional phone/email. New profiles are created and attached atomically.
Confirmation/cancellation repeat policy/scope checks under the existing ordered role
locks. See [Phase 6 report](phase-6-report.md) for availability counts, immutable confirmed
bookings, quota consumption and closure conflict review.
