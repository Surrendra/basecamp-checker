# Phase 5 — Trails, daily quotas and trail closures

## Delivered administration

Laravel admin now provides `/admin/trails`, `/admin/trail_quotas` and
`/admin/trail_closures`. All three have scoped paginated listings, AJAX DataTables,
search, detail pages, modal/full-page create and edit forms, remote Select2 choices,
validation feedback, toasts and permission-aware Actions/navigation. Indonesian and
English labels and custom validation messages are included.

Trails have mountain/basecamp/status filters and explicit activation/deactivation
confirmation. Codes are unique per basecamp, including inactive trails. Distance is
nullable, nonnegative DECIMAL(8,3), up to 99999.999. Parent basecamp cannot change.
New trails start active; normal form writes cannot change status. No physical delete
route exists. Trail details include independently paginated quotas and closures only
when the actor has the relevant child view permission (10 records per section).

Quotas have trail/basecamp/date range filters. One record identifies a trail and local
calendar date; both fields are immutable after creation. Capacity accepts integer
0..4294967295. Database unique conflicts become ordinary field validation errors.
There is no generator or delete endpoint.

Closures have trail/basecamp filters, required reason (up to 16,000 Unicode characters),
strictly increasing datetimes and a server-assigned creator. Client `created_by` is
rejected. Creator and parent cannot be reassigned. An existing closure cannot be edited
at or after its start. Overlap uses `[starts_at, ends_at)`; touching endpoints are
allowed. No delete, cancellation, or early reopening endpoint exists.

## Permission and scope matrix

All actions require an active authenticated administrator. Existing Super Admin
permission/scope exceptions apply; no unrestricted Gate bypass was added.

| Resource | List/detail/AJAX/filter choices | Create/parent choices | Edit | Activate | Deactivate |
| --- | --- | --- | --- | --- | --- |
| Trails | `trails.view` | `trails.create` | `trails.update` | `trails.update` | `trails.delete` |
| Daily quotas | `trail_quotas.view` | `trail_quotas.create` | `trail_quotas.update` | — | — |
| Closures | `trail_closures.view` | `trail_closures.create` | `trail_closures.update`, plus not started | — | — |

Every permission is intersected with AccessScopeService. Trails are constrained by
accessible basecamp IDs. Children are constrained by accessible trail IDs. Mountain
assignments inherit their child basecamps; basecamp assignments expose their mountain
for context/filtering without conferring mountain management or sibling access.
Inactive master rows remain manageable. Custom roles do not invent scope.

Scoped resolution precedes detail/edit/update authorization: foreign records return
404; insufficient action permission on an accessible record returns 403. Scoped queries
also supply counts, AJAX totals, filter results and Select2 pagination. Parent IDs from
forms are resolved again through scope. Quota/closure IDs cannot be moved to another
trail. Child records in trail detail are queried with that exact trail ID. There are
no nested record mutation routes; fabricated nested URLs return 404.

Legacy `trails.manage` does not imply any new grant. Baseline role grants are unchanged.
Permission definitions can be registered without running AuthorizationSeeder:

```sh
cd apps/backend
php artisan basecamp:register-trail-permissions
```

The command idempotently creates only the ten Phase 5 definitions in a transaction
using the access role lock convention. It does not attach/detach any role permission.
A Super Admin can then explicitly grant desired permissions using existing role
management. The command has **not** been run against the development database.
AuthorizationSeeder includes catalog definitions for new installations/tests but was
not rerun on the local development database.

## Operational semantics

- `config/trails.php` explicitly fixes operational timezone to `Asia/Makassar`.
  It is server configuration, never a client timezone input. Laravel application
  timezone remains UTC. Closure inputs/displays use local wall time at minute
  precision; storage is UTC. Existing records are not converted or rewritten.
- `quota_date` is a local calendar date. No UTC shift applies.
- Missing quota means **not configured**, never unlimited. Zero means no allocation.
  No availability or booking-consumption API is introduced.
- `basecamps.daily_capacity` remains independent master data. No copy, sum or deduction
  occurs, and seeded zeros are not represented as verified operational capacity.
- Trail status changes only that trail's master status. They do not change parents,
  quotas, closures, assignments, reservations or any other operational record.
- Closures do not change master status or cancel/modify reservations.

These semantics align with the existing schema; no conflicting data policy required
an existing-data mutation.

## Transactions, concurrency and audit

Writers take AccessManager's ordered role locks, refresh the actor, resolve current
scope and repeat policy authorization inside the transaction. Parent basecamp rows
are locked for trail saves. Quota/closure saves lock the parent trail row before
locking/updating the child. Closure overlap uses a locking read after the parent lock,
so cooperating requests serialize even when the trail initially has no closures.
Started-period checks run after acquiring locks. Unique database constraints remain
authoritative for codes and quota identity.

AuditWriter records controlled resource actions and subject IDs inside the same
transaction. Save events use empty allowed payloads; status events contain old/new
status only. No request serialization, reason, description or other free text enters
audit payloads. Audit failure rolls back the mutation. Unchanged status is idempotent.
Raw writes bypassing these services and access locks remain outside these guarantees.

This is a **locking design guarantee**, not a demonstrated concurrent-request test
result. Separate-connection concurrency testing was not performed because the configured
MariaDB service was unreachable.

## Main changed files

Paths below are relative to `apps/backend`:

- New `app/Services/Administration/{TrailAdministration,TrailTables}.php`.
- New `app/Policies/{HikingTrail,TrailQuota,TrailClosure}Policy.php`.
- New `app/Http/Controllers/Admin/TrailController.php` and
  `app/Http/Requests/Admin/TrailRequest.php`.
- New `app/Console/Commands/RegisterTrailPermissions.php`, `config/trails.php`.
- New `resources/views/admin/trails/{index,form,show,actions}.blade.php` and
  `lang/{en,id}/trails.php`.
- Updated routes, AppServiceProvider, PermissionCatalog, AdminTables, TableRequest,
  OptionRequest/OptionController, sidebar, DataTables definitions and permission labels.
- New `tests/Feature/Admin/{TrailAdministrationTest,TrailTimeTest}.php`;
  updated LocalizationTest's catalog count for the new bilingual catalog.

No migrations, dependency additions, model/schema changes, reference-seeder changes,
frontend source changes, `.env` edits, data moves or destructive database commands.
The workspace has no Git repository metadata, so Git diff/status was unavailable.

## Verification

| Check | Result |
| --- | --- |
| `pnpm build` | Passed: backend Vite and frontend production build |
| `pnpm check` | Passed: ESLint, Next route types and TypeScript |
| `pnpm test:backend` | Passed: 28 tests; 100 database tests skipped by default |
| `pnpm --filter @basecamp/backend test:ui` | Passed: 11 existing utility/regression tests |
| `vendor/bin/pint --test` | Passed |
| `php artisan view:cache` | Passed |
| Default Phase 5 tests | Passed: 4 tests, 19 assertions (timezone round-trip, numeric/window rules, date range and translations) |
| Opt-in MariaDB suite | Attempted; connection refused on configured DBngin port 3307 |
| Final targeted Phase 5 MariaDB suite | Attempted: all 11 tests stopped at connection setup, 0 passed |
| Browser visual / separate-connection concurrency | Not performed |

The connection/migration-status read was attempted with existing configuration; MariaDB
refused the connection, so migration status could not be determined. No migration was
applied. The full opt-in run likewise failed during DB connection, not an assertion of
business behavior. No SQLite/Docker substitute or test database provisioning was used.

The 11 opt-in Phase 5 tests are written for the existing isolated
`basecamp_checker_phase3_test` database. Both configured/live identity are checked before
starting per-test rollback transactions. Coverage includes validation and uniqueness,
immutable identities, zero quotas and upper bounds, timezone conversion, overlap and
touching boundaries, started closures, server creator, scoped read/table/options/writes,
legacy and individual grants, inherited mountain scope, absent nested routes, revoked
scope rechecks, status isolation, audit rollback, bilingual forms and permission-command
idempotency. These cases remain **unverified on MariaDB** in this environment.

Once the existing DBngin service and previously migrated isolated database are available:

```sh
cd apps/backend
BASECAMP_RUN_AUTH_TESTS=1 BASECAMP_RUN_DB_TESTS=1 \
DB_CONNECTION=mariadb DB_DATABASE=basecamp_checker_phase3_test php artisan test
```

## Deferred decisions

Reservation availability, concurrent quota consumption and aggregate basecamp limits
need explicit reservation-phase rules. Cancellation/early reopening needs a separate
history-preserving schema/workflow. Trail/basecamp transfers, timezone per basecamp,
and closure time precision beyond the current minute-based admin form need their own
review if requested. No reservation, payment, attendance, inspection, sanction, public
frontend or hostname-resolution workflow was implemented.

## Follow-up — GPX upload and route preview

Trail create/edit now accepts an optional `.gpx` file. Existing attachments remain when
no file is submitted; a new upload replaces the active attachment. Trail detail and
its Actions menu expose a GPX section, zoom controls and an authenticated download of
the original file. The SVG preview fits track/route coordinates, keeps track segments
separate and points north upward. It has no background map, elevation profile, external
tile provider or new dependency. GPX does not recalculate the trail's declared distance.

Validation accepts GPX 1.0/1.1 or namespace-free track/route XML with valid latitude and
longitude, up to 5 MiB and 50,000 points. Waypoint-only documents are not route tracks
and are rejected. DTD/entities, malformed XML, empty routes, invalid/out-of-range
coordinates, excessive points and other filename extensions are rejected. PHP/server
upload limits still apply. XML network loading/entity substitution is not enabled.
Only generated numeric SVG coordinates enter the preview; arbitrary XML is never
embedded in HTML. Downloads use attachment disposition, nosniff and private/no-store.

Files use randomized names on the existing private `local` disk under `trail-gpx/`.
`gpx_path` is server-controlled (not model mass assignable and prohibited in requests).
Upload uses existing trails.create/update permissions; preview/download use trails.view
and exactly the same basecamp scope. Writes recheck access within the locked transaction.
Failed saves/audits remove the newly written file. Replaced versions remain private and
unreferenced so an outer transaction rollback cannot destroy a previously referenced
file. A scheduled orphan/version retention policy is deferred; no file-delete control
was introduced. GPX content, paths and client filenames are not copied into audit data.

The additive migration `2026_11_25_000010_add_gpx_path_to_hiking_trails.php` adds only
nullable `hiking_trails.gpx_path VARCHAR(255)`. Connectivity/status were checked on both
DBngin databases; SQL was reviewed with `migrate --pretend`. The migration was applied
to the existing isolated test database, tested, and applied to development. Existing
rows/files/reference data, `.env`, role grants and original migrations were preserved.
No seeder or destructive reset was run on development.

Main follow-up files: `TrailGpx` service, `GpxFile` validation rule, the additive migration,
TrailRequest/TrailAdministration/TrailController, GPX download route, trail form/detail/
Actions templates, bilingual trails catalogs, `TrailGpxTest`, and GPX integration coverage
in `TrailAdministrationTest`. The Phase 5 test actor fixture now explicitly sets
`is_active=true`; without it the fresh Eloquent instance lacked the DB-default attribute
and authentication stopped requests before reaching feature assertions.

Verification after this follow-up:

| Check | Result |
| --- | --- |
| `pnpm build` | Passed |
| `pnpm check` | Passed |
| `pnpm test:backend` | Passed: 33 tests, 101 opt-in tests skipped |
| Backend UI utilities | Passed: 11 tests |
| `vendor/bin/pint --test` / Blade compilation | Passed |
| GPX parser/storage default tests | Passed: 5 tests, 22 assertions |
| Trail integration including GPX | Passed: 12 tests, 149 assertions |
| Full opt-in MariaDB suite | Passed: 134 tests, 2,618 assertions |

This later run supersedes the earlier MariaDB connectivity limitation: DBngin was
available during GPX implementation. Integration ran only against the guarded
`basecamp_checker_phase3_test` database with per-test transaction rollback. Upload,
replacement, multipart method spoofing, unchanged attachments, private downloads,
preview rendering, forged paths, foreign scope and audit rollback were exercised.
Browser visual and real concurrent-request testing still have not been performed.

## GPX visual refinement

The route section now uses a dedicated explorer card with a soft green coordinate grid,
layered route casing/shadow, green segment-start and gold segment-end markers, compass,
zoom percentage/fit controls, a legend and point/segment/master-distance cards. Zoom
reset also returns the scroll viewport to its origin. Labels remain bilingual. The
background is explicitly a schematic diagram, not surveyed terrain or a tile map.
No dependency, database, upload or permission behavior changed. Main files are the GPX
section in `admin/trails/show.blade.php`, scoped `gpx-*` CSS, the shared download icon and
both trails translation catalogs.

Validation: production build, frontend checks, default backend suite (33 passed,
101 opt-in skipped), 11 UI utilities, 12 isolated MariaDB trail tests (149 assertions),
Pint and Blade compilation passed. Browser visual inspection was not performed.

## GPX 3D relief and elevation analysis

The existing GPX detail section now offers 3D/2D switching. Recorded elevations drive
an orthographic orbit view with a dark stage, ground footprint, translucent vertical
route curtains, an elevation color ramp and endpoint markers. Drag/pointer gestures,
arrow keys, rotation/tilt buttons, zoom/reset and a 1–5× vertical exaggeration slider
control the camera. The default is 3D when valid elevations exist; without them the
viewer stays in 2D and explicitly reports unavailable elevation data. This is **route
relief**, not a mountain terrain surface or DEM; no surrounding terrain is invented.

Parser support reads direct, namespace-matching `<ele>` children in meters for both
track and route points, including existing uploaded files without re-upload. Empty,
non-numeric, non-finite or implausible elevations outside -12,000..100,000 meters are
treated as missing, preserving the valid geographic route. Zero and negative elevations
within that range remain valid. No model/schema/storage migration is needed.

Laravel computes gain and loss from positive/negative deltas between adjacent valid
elevation readings within each original segment. Missing readings and segment breaks
reset the comparison: neither contributes an artificial ascent/descent. Totals are raw,
without smoothing or a noise threshold, rounded to one decimal meter. GPS noise can
inflate these figures. If there is no valid adjacent pair, gain/loss are unavailable
(`—`), rather than an asserted zero. A valid flat pair produces zero. Minimum, maximum
and coverage counts use all valid source readings. Partial coverage is explicitly labeled.

The elevation profile uses cumulative horizontal Haversine distance within segments;
it does not add distances across segment boundaries. Separate profile runs preserve
missing-data gaps. Its distance is derived from the GPX, independent of the master
trail's manually entered distance. Preview geometry is sampled to at most 4,000 points
per layer (and approximately 1,000 selected runs for highly fragmented files), retaining
selected run endpoints and sampling across the full route rather than truncating its
end. Gain/loss and other statistics always use all source points, not display samples.

No dependencies, external elevation requests, map tile services, permissions, database
writes or public-frontend changes were introduced. Safe numeric geometry is serialized
as escaped JSON; raw uploaded XML is not injected into the viewer. Canvas observers and
animation frames are cleaned up on teardown; child refs are read after Alpine's next
tick. The existing SVG 2D route remains available alongside the server-rendered profile.

Main files changed: `app/Services/Administration/TrailGpx.php`,
`resources/js/admin/gpx-explorer.js`, `resources/js/app.js`, trail detail Blade,
`resources/css/app.css`, bilingual trails catalogs, `TrailGpxTest`, the existing
trail integration fixture/assertions, and `tests/Frontend/gpx-explorer.test.mjs`.

Verification:

- `pnpm build`, `pnpm check`, Pint and Blade compilation passed.
- Default backend: 38 passed, 101 opt-in database tests skipped.
- Full isolated MariaDB suite: **139 passed, 2,703 assertions**; each DB test rolls back.
- UI utilities: **14 passed**, including orbit math, pointer/keyboard bounds/reset,
  deferred initialization, finite Canvas draw coordinates and lifecycle cleanup.
- GPX tests: 10 passed, 67 assertions, covering gain/loss, raw-data sampling independence,
  partial/absent/invalid/isolated elevations, zero/negative values and segment boundaries.
- Browser inspection was attempted, but the browser access host was unavailable; no
  direct visual or responsive-browser verification is claimed. No new concurrency
  testing was needed for this read-only viewer change.

## Online topographic and satellite maps

Exploration now defaults to **Topographic**, with **Satellite**, **3D elevation** and
**2D route** tabs. Online maps include the complete geographic GPX geometry, route
casing, start/end markers, metric scale, drag/pinch controls and zoom/fit controls.
Segment breaks are preserved in a multi-polyline, including points without elevation.
Two path layers and endpoint markers avoid creating separate layers for every segment.
Switching basemaps preserves the view; reset fits the whole route. Existing 2D/3D and
elevation statistics continue to work without access to online tiles.

Leaflet **1.9.4** is the one added dependency, justified by interactive tile rendering,
geographic bounds, touch controls, attribution and route overlays. It is installed in
`apps/backend/package.json` with the pnpm lockfile updated; no npm/yarn lockfiles or
backend React/Vue were introduced. Leaflet JS is dynamically loaded only for map modes;
CSS is bundled with backend assets. The public Next.js frontend source is unchanged.

Provider configuration is server-owned in `config/trails.php`:

- Topography: `https://tile.opentopomap.org/{z}/{x}/{y}.png`, zoom 2–17.
  OpenTopoMap is served by Top-O-Map. Current credits, provider logo, licence, terms
  and privacy links remain visible. The direct Top-O-Map endpoint returned a large
  testing watermark during validation; the OpenTopoMap endpoint returned a normal
  contour/shaded topographic tile and is the selected default.
- Satellite: Esri World Imagery, zoom 2–19, with the service's Esri/Vantor/Earthstar/GIS
  User Community credit. Imagery is not live and resolution varies by location.

Only the selected basemap requests tiles. Switching to 2D/3D removes the active tile
layer. Loading/error states, retry and a 2D fallback are available. Attribution and
provider branding have separate space at mobile widths. Initialization handles rapid
mode switching and teardown while a dynamic import is pending; event handlers and
map resources are removed on component destruction.

No new grants, route access paths, schema changes, database mutations or external GPX
uploads were added. Geographic overlay data stays behind the existing scoped trail
page. Tile requests are made directly by the browser and disclose the viewed tile area
and normal network metadata to the selected provider; the GPX file, trail name and
application credentials are not sent to tile services. Normal provider terms, branding,
availability and deployment usage requirements apply. No paid account or subscription
was created, and no secret/API key is committed. Providers can be replaced server-side.

Primary references checked for configuration:

- [Leaflet installation](https://leafletjs.com/download) and
  [API reference](https://leafletjs.com/reference.html).
- [Top-O-Map integration and attribution](https://top-o-map.com/map-integration.html),
  [current OpenTopoMap hosting](https://top-o-map.com/).
- [Esri World Imagery service metadata and credits](https://services.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer).

Main changed files: `TrailGpx.php` (geographic overlay coordinates), `config/trails.php`,
`resources/js/admin/{gpx-explorer,gpx-map}.js`, trail detail Blade, backend CSS,
bilingual trails catalogs, backend package manifest, pnpm lockfile, GPX parser tests
and `tests/Frontend/gpx-map.test.mjs`.

Checks passed: workspace production build and frontend lint/types, 39 default backend
tests (101 opt-in tests skipped), **140 isolated MariaDB tests / 2,721 assertions**,
Pint, Blade compilation and **18 UI tests**. Final backend asset rebuild and UI rerun
also passed after optimizing overlay layers and attribution layout. Map tests exercise
geographic bounds/segment separation, basemap replacement/attribution, tile failure,
retry, zoom limits, no-elevation maps, rapid mode changes and teardown during imports.

Live checks fetched one public Bali-area example tile from each selected provider:
both returned HTTP 200 with valid PNG/JPEG images, inspected locally. These establish
sample tile availability, not a full browser test. Browser visual, touch and responsive
QA has not been performed for this follow-up; prior browser tooling was unavailable.
