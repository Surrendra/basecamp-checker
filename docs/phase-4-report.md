# Phase 4 — Mountain and Basecamp master data

## Delivered scope

Laravel administration now supports mountains and basecamps at `/admin/mountains`
and `/admin/basecamps`. Both have permission-aware navigation, paginated listings,
search, active/inactive filters, details, create/edit forms, and explicit status
confirmation. Basecamps additionally have a mountain filter and a scoped remote
Select2 parent picker. Mountain details list only related basecamps the actor may
view, with separate pagination. Parent names on basecamp records are contextual
information; a link to independently protected mountain administration is not implied.

Existing Premium Nature Blade/Tailwind components, DataTables, Select2, modal forms,
AJAX validation, toasts, and the Actions dropdown are reused. Details use normal
pages; create/edit support both full pages and authorized form fragments. All new
UI and business-validation messages have matching Indonesian and English catalogs.
No dependency, public Next.js feature, hostname resolution, or operational workflow
was added.

## Access matrix

Every row below also requires an active authenticated administrator. Scope is the
existing AccessScopeService union of active system roles and current assignments.
A permission alone does not create resource scope.

| Action | Permission | Super Admin | Other actors |
| --- | --- | --- | --- |
| Mountain list/detail/AJAX | `mountains.view` | All mountains | Explicit assigned mountains for mountain admins; assigned basecamp parents for basecamp admins/staff |
| Create mountain | `mountains.create` | Allowed | Denied: creating a new global mountain has no existing assignment scope |
| Edit/activate mountain | `mountains.update` | All mountains | Mountain admin with an explicit active assignment to that mountain |
| Deactivate mountain | `mountains.delete` | All mountains | Same explicit mountain-management scope |
| Basecamp list/detail/AJAX | `basecamps.view` | All basecamps | Child basecamps of assigned mountains, or directly assigned basecamps |
| Create basecamp | `basecamps.create` | Any existing parent mountain | Mountain admin with an explicit active assignment to the submitted parent mountain |
| Edit/activate basecamp | `basecamps.update` | All basecamps | Only basecamps in current accessible scope |
| Deactivate basecamp | `basecamps.delete` | All basecamps | Only basecamps in current accessible scope |
| Parent Select2 options | Create-basecamp policy | All mountains | Manageable, explicitly assigned mountains only |
| Mountain filter options | `basecamps.view` | All mountains | Visible mountains only |

The existing Super Admin exception remains inside permission/scope checks. No grants
were added, no production seeder was run, and legacy `mountains.manage` or
`basecamps.manage` grants are not silently treated as the granular CRUD permissions.
Consequently existing non-super roles without granular grants do not acquire new
navigation or capabilities. Administrators can explicitly grant the existing catalog
permissions through role management. Custom roles alone do not invent scope inheritance.

Policies protect reads and actions. Record resolution uses scoped queries before
rendering detail/edit views or accepting updates. Inaccessible records return 404;
missing action permission on an accessible record returns 403. AJAX totals, filtered
counts, search, pagination and option results are computed from scoped queries.
Foreign mountain filters return no matching rows rather than exposing foreign data.

## Data validation and invariants

- Existing schema and models are reused; no migrations or model/schema changes.
- Unique codes: required strings of at most 40 characters. Names: required, at most 255.
- Mountain description/basecamp address: nullable, at most 16,000 characters so even
  four-byte UTF-8 content fits existing MariaDB TEXT columns.
- Elevation: nullable nonnegative decimal, at most two fractional digits, up to 999999.99.
- Coordinates: nullable, at most seven fractional digits, latitude -90..90 and
  longitude -180..180. Contact phone: nullable text, at most 40 characters.
- Daily capacity: integer 0..4294967295, matching the existing unsigned column;
  this is master data, not a reservation availability/quota implementation.
- Subdomains are trimmed and lowercased before validation. A valid ASCII DNS label
  has 1..63 characters, letters/numbers at its edges, and optional interior hyphens.
  The existing configured reserved list (`admin`, `api`, `www`, `mail`, `static`)
  is enforced, including any additional configured labels. Uniqueness includes
  inactive basecamps; update exclusions use the authorized route target.
- Database unique constraints remain authoritative. Concurrent unique conflicts
  become ordinary field validation errors when the conflicting code/subdomain exists.
- Basecamp parent mountain is immutable after creation, including for Super Admin.
  Both FormRequest and the transactional service reject transfers. Basecamp-admin
  parent visibility never grants mountain administration or basecamp creation.
- Client `id`/`basecamp_id` cannot override a route target. Save forms cannot change
  status; status has a separate validated and authorized endpoint. `mountain_id`
  is prohibited on mountain writes and checked against authorized scope on basecamp
  creation or the immutable existing parent on update.

## Status semantics and transaction behavior

New records start `active`. `PATCH /admin/{mountains|basecamps}/{record}/status`
accepts only `active` or `inactive`; normal editing cannot bypass its authorization.
Activation requires update permission, deactivation uses the existing delete permission.
There is no destructive DELETE route for these master records. The shared confirmation
helper now supports PATCH with an explicit status and table refresh target while retaining
DELETE behavior for existing user/assignment confirmations.

Status describes the master record only. Inactive records remain visible/manageable
under the same permissions and assignments. Mountain deactivation does not change child
basecamp status. Neither transition revokes staff assignments, disables accounts, alters
reservations, changes historical data, or rewrites settings. Reactivation restores only
that record's master status. Future public/reservation workflows must explicitly check
both parent mountain and basecamp status and define their own availability behavior.
Creating/editing under an inactive parent is allowed for administration; this does not
open booking or public access. Status changes are idempotent: an unchanged status does
not create another audit event.

Writes use transactions. The service takes the existing AccessManager role locks before
refreshing the actor and checking policy/scope again; updates lock the target master row.
This follows existing access writers so normal role/assignment revocations cannot race a
master-data write. Raw SQL or writers bypassing that lock convention remain outside this
application guarantee. Existing append-only auditing records create/update and status
changes in the same transaction. Audit failure rolls back the master write. Payloads
contain status only, never descriptions, addresses, phone numbers, or whole requests.

## Primary file inventory

New backend files:

- `app/Http/Controllers/Admin/MasterDataController.php`
- `app/Http/Requests/Admin/MasterDataRequest.php`
- `app/Http/Requests/Admin/MasterIndexRequest.php`
- `app/Http/Requests/Admin/MasterStatusRequest.php`
- `app/Services/Administration/MasterData.php`
- `app/Services/Administration/MasterDataTables.php`
- `resources/views/admin/master/{index,form,show}.blade.php`
- `resources/views/admin/partials/master-actions.blade.php`
- `lang/{id,en}/master.php`
- `tests/Feature/Admin/MasterDataTest.php`

Updated integration points:

- `routes/web.php`: master-data routes and server-owned resource defaults.
- `app/Policies/{Mountain,Basecamp}Policy.php`: list/create/deactivation policies.
- `app/Services/Administration/AdminTables.php` and
  `app/Http/Requests/Admin/TableRequest.php`: new scoped table resources/filters.
- `app/Http/Controllers/Admin/OptionController.php` and
  `app/Http/Requests/Admin/OptionRequest.php`: separate parent/filter option contexts.
- `app/Rules/BasecampSubdomain.php`: localized validation message.
- `resources/views/components/admin/sidebar.blade.php`: permission-aware navigation.
- `resources/js/admin/datatable.js`: mountain/basecamp column definitions.
- `resources/js/admin/{modal,modal-state}.js`: explicit status confirmation support.
- `tests/Feature/Admin/LocalizationTest.php`: new matching translation catalog.
- `tests/Frontend/admin.test.mjs`: confirmation payload/refresh and legacy regression test.

Paths above are relative to `apps/backend`. This report and the RBAC/scope notes are
in `docs/`. Existing `.env`, DBngin configuration, dependency files, seed grants,
migrations, and public frontend source were preserved.

## Verification

Validation uses application request-dispatch tests and utility tests, not a browser
or a Postman/live HTTP certification.

| Check | Result |
| --- | --- |
| `pnpm build` | Passed: backend Vite and public frontend production builds |
| `pnpm check` | Passed: frontend ESLint and TypeScript |
| `pnpm test:backend` | Passed: 24 default tests; 87 opt-in database tests deliberately skipped |
| `pnpm --filter @basecamp/backend test:ui` | Passed: 11 utility tests |
| Backend `vendor/bin/pint --test` | Passed |
| Backend `php artisan view:cache` | Passed |
| Full opt-in MariaDB suite | Passed: 111 tests, 2,269 assertions (21 new Phase 4 tests) |

The integration suite is guarded by both configured and live database identity checks.
It runs only against the existing separate `basecamp_checker_phase3_test` MariaDB
with a transaction rolled back per test; it does not migrate or reset the schema.
The reused database name reflects the existing safety guard, not the milestone scope.

```sh
cd apps/backend
BASECAMP_RUN_AUTH_TESTS=1 BASECAMP_RUN_DB_TESTS=1 \
DB_CONNECTION=mariadb DB_DATABASE=basecamp_checker_phase3_test php artisan test
```

New tests cover schema ranges and Unicode text boundaries, unique codes/subdomains,
normalization and reserved labels, individual action permissions, unchanged baseline
grants, list/detail/edit/table/option scope, sibling isolation, forged IDs, immutable
parents, scope revocation, explicit staff grants, no-assignment actors, status transitions,
idempotency, audit rollback, localization, and escaped user content. UI utility tests
verify PATCH status payload/refresh and retain legacy DELETE confirmation behavior.

## Limits and deferred decisions

- Real-browser visual, keyboard and responsive QA has not been performed for Phase 4.
- Basecamp transfers remain unavailable. A future transfer feature needs explicit rules
  for existing staff, descendants, operational records, public identity and audit history.
- No permission deployment change is pending: unchanged role grants are intentional.
- Subdomain renames are allowed on authorized edit; redirects/aliases, DNS provisioning,
  hostname resolution, and public frontend cache behavior are outside this milestone.
- Status has no operational side effects. Reservation acceptance under inactive records
  and handling of existing bookings must be specified in that future workflow.
- No unresolved decision blocks this master-data implementation.
