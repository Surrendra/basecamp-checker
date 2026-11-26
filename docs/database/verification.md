# Phase 2 implementation and verification

Verified November 23, 2026 (Asia/Makassar).

## Implemented modules

Authentication reference schema, mountain/basecamp management, hiker profiles,
reservation records, versioned regulations, hybrid inspection records and custody,
violations/sanctions, incidents, and audit history are represented by 34 entities
in eight migrations. Laravel password reset tokens and sessions are also included.
There is no CRUD UI, controller, workflow service, payment, notification delivery,
frontend change, or added package dependency.

## Database connectivity — blocked

The existing backend connection remains MariaDB at `host.docker.internal:3307`,
database `basecamp`. No environment file or database credential was changed. The
requested DBngin connection is authoritative; Phase 1 Docker MariaDB was not used.

Both ordinary and approved elevated `php artisan db:show --counts` failed:

```text
SQLSTATE[HY000] [2002] php_network_getaddresses:
getaddrinfo for host.docker.internal failed: nodename nor servname provided, or not known
```

`php artisan migrate:status` also failed on the same DNS error. As a result,
existing database tables and applied migrations cannot be established. No migrations,
seeders, live factory inserts, schema resets, or destructive commands were run.
The developer must restore reachability of the configured hostname/server. The
implementation does not change host resolution or substitute another database.

## Checks and commands

All PHP commands below run in `apps/backend`:

| Check | Result |
| --- | --- |
| `php artisan --version` | Laravel 13.43.0 |
| `php artisan db:show --counts` | Blocked by configured hostname DNS resolution |
| `php artisan migrate:status` | Blocked by the same DNS resolution error |
| `composer test` | 19 total: 9 passed, 10 explicitly skipped; 426 assertions |
| `composer validate --strict` | Passed |
| `vendor/bin/pint` | Formatted new/changed PHP files |
| `vendor/bin/pint --test` | Passed |
| PHP syntax checks (`php -l`) | Passed across app, database, config, tests |
| Offline MariaDB grammar compilation | All eight migrations compiled; 36 CREATE TABLE statements |
| Offline foreign-key structure review | Parent tables/unique keys, columns, ordering, and RESTRICT deletion checked |

The offline test uses a MariaDB grammar-only connection with an intentionally
unusable PDO resolver and a declared compilation version of 11.8.0. It neither
connects nor modifies application database configuration. This is SQL compilation,
not proof that the configured server accepts the DDL. No SQLite, MySQL, or alternate
MariaDB server was used. CHECK constraints, FK behavior, seeder repeatability, and
factory graph insertion still need live MariaDB verification.

Tests cover reserved/invalid subdomains, encrypted and hidden identity storage,
rejection of sensitive/nested audit payloads, append-only regulation versions,
factory discovery and all typed relationships, tenant query qualification, decimal
casts, and compilation of every migration. Database tests are gated by
`BASECAMP_RUN_DB_TESTS=1`; without it, the normal suite makes no live DB connection.
When opted in, connection errors fail tests rather than silently skipping them.
Integration tests perform fixture writes in transactions that are rolled back;
they do not create, migrate, truncate, reset, or drop schemas.

The live tests cover seeder reruns, all 34 factory insert graphs, duplicate subdomains,
reserved labels, cross-basecamp trails, duplicate reservation participants, duplicate
quotas, cross-reservation custody, missing personal ownership, and restricted deletion.
These are present but were not executed because connectivity is unavailable.

## Safe follow-up after connectivity is restored

1. Inspect `php artisan db:show --counts` and `php artisan migrate:status`.
2. Compare existing tables with these migrations; do not run against conflicting
   pre-existing tables. A missing migration repository on a genuinely empty database
   is expected. Investigate any partial or previously managed schema before continuing.
3. Review SQL and migration files. Once the state is confirmed appropriate, use only
   `php artisan migrate`. MariaDB DDL is not atomic; a partial failure needs inspection
   before retrying. Do not use schema resets, rollback/drop, `migrate:fresh`, or `db:wipe`.
4. Run `php artisan db:seed` on the approved development database. Rerun it to confirm
   expected natural-key repeatability. No users, passwords, or identities are seeded.
5. Run `BASECAMP_RUN_DB_TESTS=1 php artisan test --filter=MariaDbIntegrityTest`.
   Transactional cleanup preserves pre-existing rows; auto-increment IDs can still advance.
6. Inspect migration status and foreign keys on the actual server and record results.

## Migration inventory

- `2026_11_23_000001_create_authentication_tables.php`
- `2026_11_23_000002_create_mountains_and_basecamps_tables.php`
- `2026_11_23_000003_create_hikers_tables.php`
- `2026_11_23_000004_create_reservations_tables.php`
- `2026_11_23_000005_create_regulations_tables.php`
- `2026_11_23_000006_create_hybrid_inspections_tables.php`
- `2026_11_23_000007_create_violations_and_sanctions_tables.php`
- `2026_11_23_000008_create_incidents_and_audit_tables.php`

## Eloquent model inventory

`AuditLog`, `Basecamp`, `BasecampRegulation`, `BasecampSetting`, `Hiker`, `HikerCheckLog`, `HikerEmergencyContact`, `HikerSanction`, `HikerViolation`, `HikingTrail`, `IncidentReport`, `InspectionEvidence`, `InspectionItem`, `InspectionItemRecord`, `InspectionReconciliation`, `Mountain`, `Permission`, `RegulationAcceptance`, `Reservation`, `ReservationDetail`, `ReservationStatusLog`, `Role`, `RolePermission`, `SanctionRule`, `SharedItemAssignment`, `SharedItemCustodyLog`, `TrailClosure`, `TrailQuota`, `User`, `UserBasecamp`, `UserRole`, `ViolationType`, `WasteInspection`, `WasteInspectionDetail`.

Every model has a matching factory. See [relationships](relationships.md) for the
complete method inventory, [schema](schema.md) for every column/index/constraint,
and [ERD](erd.md) for the Mermaid diagram.

## Changed files

- `apps/backend/database/migrations/`: eight new ordered migrations; no prior migration was overwritten.
- `apps/backend/app/Models/`: 33 new models and the existing User model with added relationships.
- `apps/backend/app/Models/Concerns/AppendOnly.php`: event/version mutation protection.
- `apps/backend/app/Rules/BasecampSubdomain.php`: reusable DNS-label/reserved-name rule.
- `apps/backend/app/Casts/AuditValues.php`: narrow non-sensitive audit payload allowlist.
- `apps/backend/database/factories/`: 33 new factories and updated UserFactory with random credentials.
- `apps/backend/database/seeders/`: AuthorizationSeeder, ReferenceDataSeeder, DevelopmentSeeder;
  DatabaseSeeder now orchestrates them. No production admin/password is seeded.
- `apps/backend/config/basecamp.php`: reserved list now also includes mail and static.
- `apps/backend/phpunit.xml`: removed inherited SQLite overrides; tests preserve configured MariaDB.
- `apps/backend/tests/Feature/Database/`: offline model/rule/DDL tests and gated live integrity tests.
- `docs/database/`: schema, relationships, business rules, ERD, and this verification report.
- Root/backend README and AGENTS plus `docs/architecture.md`: Phase 2 boundaries and safe database guidance.

No `.env`, credentials, package manifest, dependency lockfile, frontend source, or
Docker configuration was changed. There was no Git repository metadata at inspection,
so changes are reported by file inventory rather than Git diff. No commits were made.

## Unresolved decisions and Phase 3 recommendations

First restore configured MariaDB connectivity, review the actual schema state, apply
safe additive migrations, and execute live verification. Resolve per-mountain and
per-basecamp role scope, basecamp timezone semantics, identity retention/access,
regulation publishing/version windows, and item baseline/unit rules before CRUD.
[Business rules](business-rules.md) enumerates every cross-table obligation that must
be enforced by future Form Requests, Policies/Gates, and transactional services.

Phase 3 should establish authentication and tenant-scoped authorization, followed
by mountain/basecamp/trail administration. Keep reservation/check-in/inspection
workflows as separately reviewed milestones; do not treat database safety checks
as complete operational workflows.
