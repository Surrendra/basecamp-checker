# Phase 6 — Administrative individual and group reservations

## Delivered scope

Laravel administration now supports reservations at `/admin/reservations`:

- Scoped searchable/paginated listings with basecamp, trail, local departure-date
  range, type and lifecycle filters. Search matches codes or participant names.
- Detail pages with paginated participants, append-only status history, departure-date
  quota allocation and intersecting closure windows.
- AJAX/full-page draft create/edit, dynamic participant rows, one leader, scoped
  Select2 basecamp/trail/hiker choices, confirmation/cancellation dialogs, toasts and
  validation summaries. Nested participant validation identifies bracket-named controls.
- Server-generated reservation codes and creator, atomic confirmation, cancellation
  before departure, strict action policies and transaction-coupled audit events.
- English/Indonesian UI, including custom validation and permissions labels.

No public booking frontend, payments, check-in/out, inspection, sanctions, notifications,
confirmed rescheduling, participant changes after confirmation or hostname resolution
was implemented. GPX/map exploration and previous administration modules are retained.

## Decisions implemented

### Drafts and participants

An individual reservation has exactly one participant. A group has 2–200 participants;
200 is the administrative per-reservation limit in this phase. Both have exactly one
leader selected by participant index. The server rejects repeated existing hiker IDs,
forged participant fields/IDs, client status/code/creator and malformed time windows.
Each new participant starts independently as `registered`. Creating/editing a draft
requires a future departure time; drafts may be prepared under inactive parents but
cannot be confirmed until all operational checks pass.

Parent basecamp is immutable after creation. A draft may change its trail within that
basecamp, dates, type, notes, participant membership and leader. Existing participant
row IDs are retained when the hiker is retained. Removed draft participant rows are
audited and deleted; reservation records and status history are never deleted.
Operational references or non-registered attendance block draft mutations and normal
transitions so this phase does not rewrite later-workflow data.

New hiker profiles store **full_name**, optional **phone** and **email**, and are created/linked in the reservation
transaction. Existing hiker profiles remain read-only here. Non-super lookup/reuse is
limited to profiles already linked to reservations in accessible basecamps; Super
Admins can choose any profile. Scoped hiker options return name, ID, phone and email for the participant editor. A client
cannot assign user IDs, identity documents, attendance state or arbitrary profile data.
Names are not reliable identity keys: equal names on newly created profiles do not
establish that they are the same person. Cross-reservation deduplication, profile editing,
identity collection, contact editing of shared existing profiles and a standalone hiker module remain future work.

### Confirmation and quota consumption

Allowed transitions are `draft → confirmed` and `draft/confirmed → cancelled`.
`in_progress`/`completed` are readable existing schema statuses, with no transition
endpoints in this phase. A successful repeated confirm/cancel is idempotent under its
own permission/scope, without duplicate history/audit or allocation. Cancellation still
requires a valid reason on retries.

- Drafts do not allocate quota. Confirmation allocates one place per participant,
  for the **local departure date only**, even on multi-day trips.
- Missing quota is unconfigured; zero capacity rejects confirmation. A group is never
  partially confirmed when capacity is insufficient.
- Allocation is derived from participant rows joined to reservations. There is no
  independently stored consumption counter. Confirmed reservations consume quota;
  `in_progress` and `completed` retain their allocation to avoid silently releasing
  capacity when those future workflows are introduced. Draft/cancelled reservations
  do not consume. Individual attendance never releases a booking allocation here.
- `basecamps.daily_capacity` remains independent; no aggregate basecamp limit is assumed.
  Seeded zero basecamp capacities are not treated as verified operating limits.
- Updates/creation of daily quotas reject capacity below already allocated participants,
  including retained historical allocations. Existing over-allocation, if any, is not
  silently repaired and further confirmations fail until staff resolve it.

Confirmation requires active mountain, basecamp and trail, a future departure and no
closure intersecting the **whole trip** `[starts_at, expected_return_at)`. Touching
endpoints are permitted. A long trip therefore still checks closures after its first
quota date. Administrative confirmation does not use the public-oriented
`basecamp_settings.reservations_enabled` flag; its meaning for public booking remains
outside this phase.

### Cancellation and closure review

Before departure, cancellation requires a nonblank reason of at most 16,000 characters.
It changes the reservation to cancelled and its still-registered participants to
cancelled in one transaction, releasing allocation through the derived query. It
preserves profiles, participant rows, original booking context and status history.
It never creates a check-in/out or inspection event. Cancellation after departure or
against attendance/operational records is rejected and needs a later workflow.

A new/edited future closure that intersects confirmed reservations requires the
explicit `acknowledge_reservation_conflicts` checkbox. The acknowledgement records an
additional controlled audit event in the closure transaction. Closure detail lists
paginated affected reservations only for actors with reservations.view. Reservation
detail warns about intersecting closure windows. No closure cancels reservations or
changes their status. Acknowledgement is a staff review/handling commitment, **not** a
per-reservation conflict-resolution state machine; tracked remediation is deferred.

### Time handling

The existing explicit operational timezone is Asia/Makassar; inputs/displays have
minute precision and datetimes are stored in UTC. Departure-date filters and quota
allocation use local midnight boundaries converted to UTC. `quota_date` remains a
local date. A 00:15 departure can be on the preceding UTC day while correctly using
the intended local calendar date. No client timezone or basecamp ID is trusted.

## Authorization matrix

Every action additionally requires active authenticated administrative access and
AccessScopeService's accessible basecamps. Explicit mountain assignments inherit child
basecamps; parent mountain visibility through a basecamp does not grant sibling scope.

| Action | Permission | Scope/extra rules |
| --- | --- | --- |
| List, detail, AJAX, counts, filter options | `reservations.view` | Accessible basecamps only |
| Create draft | `reservations.create` | Submitted basecamp and matching trail in scope |
| Edit draft | `reservations.update` | Draft in scope; immutable basecamp; no operational records |
| Confirm | `reservations.confirm` | Draft in scope; parent status, full trip closure and quota checks |
| Cancel | `reservations.cancel` | Draft/confirmed in scope, before departure, no operational records; reason required |
| Form options / existing hiker selection | Create or update authority | Scope-limited resources/profiles; no contact/identity details |
| Super Admin | Existing permission/scope exception | All records, with the same workflow invariants |

Scoped resolution precedes action authorization: foreign record IDs return 404;
insufficient action permission on accessible records returns 403. Fabricated nested
participant mutation URLs are absent. Lists/counts/Select2/detail sections all use the
same ownership boundary. Quota and intersecting closure dates on reservation detail are
availability context under reservations.view, not access to separate quota/closure
administrative mutation endpoints. Staff without reservation viewing authority receive
a generic closure-conflict acknowledgement requirement, with no reservation IDs/names.

Existing granular reservation grants retain their meaning. Legacy reservations.manage
is not treated as update/confirm/cancel. The new `reservations.confirm` permission is
catalog-only until explicitly granted; no non-super role receives an automatic grant.

## Transactions, auditing and concurrency limits

Reservation writers take AccessManager's ordered role locks before refreshing the actor
and rechecking scope/policy. Writes additionally lock reservation/parent basecamp and
trail rows. Confirmation locks mountain state, the selected quota and a current locking
read of allocated participant rows. Quota/closure writers already follow the same role
locks and trail-parent convention, so normal access revocations, quota reductions,
closure insertions and confirmations serialize across these services.

Group confirmation, cancellation, participant sync, minimal profile creation, history
and audit are transaction-coupled. Audit failure rolls back every mutation. Audit events
cover reservation creation/update/status, participant add/update/removal/cancellation,
new minimal hiker profiles and closure acknowledgements. Payloads contain allowed
status/attendance scalars only (or empty payloads); no names, notes, cancellation reasons,
identity/contact data or whole requests. Cancellation reason is stored in the intended
append-only ReservationStatusLog, not in the audit payload. Raw/bulk writes bypassing
these workflow services/locks remain outside the application guarantee.

**Concurrency evidence:** sequential competing confirmations for the last seat are
covered, as are atomic group failure and later-participant audit rollback. Actual
simultaneous requests on separate DB connections were **not** exercised. Thus the
cross-request guarantee is based on the shared lock design, not a measured race-test
result. Existing isolated tests create fixtures in rollback-only outer transactions;
committing shared race fixtures would require a separately reviewed harness. The
conservative global role locks also serialize otherwise unrelated admin operations;
throughput tuning must preserve access-revocation safety and lock ordering.

## Database and permission rollout

Existing reservations, reservation_details, reservation_status_logs, hikers, quotas,
closures and audit tables are reused. **No schema/model migration or dependency was
added in Phase 6.** DBngin connectivity/migration status was checked; all existing
migrations were already applied. `.env`, reference Bali data and relation ownership
were preserved. No destructive reset, production test data or authorization seeder run.

Permission definitions can be registered idempotently without changing role grants:

```sh
cd apps/backend
php artisan basecamp:register-reservation-permissions
```

The command registers view/create/update/confirm/cancel definitions under ordered role
locks. It was applied to the configured DBngin development database after verification.
Only definitions are registered; Super Admin can choose grants through role management.
AuthorizationSeeder remains available for new installations and test fixtures, but was
not rerun on development. Existing super-admin permission checks do not require explicit
pivots. Registering definitions does not provide scope or activate inactive accounts.

## Main file inventory

Paths below are relative to `apps/backend`:

- `app/Services/Administration/{ReservationAdministration,ReservationInput,ReservationCapacity,ReservationTables}.php`
- `app/Policies/ReservationPolicy.php`
- `app/Http/Controllers/Admin/{ReservationController,ReservationOptionController}.php`
- `app/Http/Requests/Admin/{ReservationRequest,ReservationIndexRequest,ReservationTransitionRequest,ReservationOptionRequest}.php`
- `app/Console/Commands/RegisterReservationPermissions.php`
- `resources/views/admin/reservations/{index,form,show,actions,transition}.blade.php`
- `resources/js/admin/reservation-form.js`, `lang/{en,id}/reservations.php`
- `tests/Feature/Admin/{ReservationAdministrationTest,ReservationInputTest}.php`

Integration changes: web routes, AppServiceProvider, PermissionCatalog, sidebar,
AdminTables/TableRequest, DataTables definitions, app JS registration, AJAX nested error
matching, quota/closure transactional guards and conflict/acknowledgement views,
permission translations, LocalizationTest's new catalog count and UI utility coverage.
Documentation: this report plus RBAC/scope notes and the README entry.

## Verification

| Check | Result |
| --- | --- |
| `pnpm build` | Passed: backend Vite + public frontend production build |
| `pnpm check` | Passed: frontend ESLint and TypeScript |
| `pnpm test:backend` | Passed: 41 tests; 120 opt-in database tests skipped |
| Backend UI utilities | Passed: 19 tests |
| Backend `vendor/bin/pint --test` | Passed |
| `php artisan view:cache` | Passed |
| Full opt-in MariaDB suite | Passed: **161 tests, 3,048 assertions** |
| Default Phase 6 validation tests | Passed: 2 tests, 14 assertions |
| Phase 6 MariaDB cases | Included: 19 tests |
| Browser visual / real simultaneous-request race test | Not performed |

MariaDB tests use the guarded existing `basecamp_checker_phase3_test` database, verify
configured/live identity and roll back each test; no migrations or reset traits run.

```sh
cd apps/backend
BASECAMP_RUN_AUTH_TESTS=1 BASECAMP_RUN_DB_TESTS=1 \
DB_CONNECTION=mariadb DB_DATABASE=basecamp_checker_phase3_test php artisan test
```

Coverage includes individual/group constraints, leadership, duplicate/forged IDs,
creator/code ownership, local/UTC day boundaries, quota absence/zero/insufficiency,
closure overlaps/boundaries, inactive parents, confirmed immutability, cancellation
reason/timing/history/idempotency, scope/policy/options/counts/nested isolation,
revocations, quota reduction, closure acknowledgement, audit failure rollback, bilingual
views, permission-command grant preservation, and previous administration/map regressions.

## Deferred decisions

A later phase must specify check-in/out and late cancellation, participant amendments,
confirmed rescheduling, cross-basecamp transfers, hiker identity/deduplication and
privacy lifecycle, public booking enablement, aggregate basecamp capacity, notifications,
payments, formal closure remediation and realistic concurrent-request load/race testing.
None of these introduces an automatic booking or sanction action in this implementation.

## Follow-up — Full-page reservation forms

Create and draft-edit links now navigate to full admin pages instead of opening modal
fragments, including edit links returned by AJAX action menus. The form always uses
the admin layout, adds Back navigation, limits content width for readability and keeps
Save/Cancel actions in a sticky footer. Successful AJAX saves navigate to the reservation
list; validation failures keep the user and entered data on the form page. Confirmation
and cancellation review dialogs remain available through their existing workflow.

Changed files: reservation index/actions/form Blade templates, ReservationController's
form response and `resources/js/admin/reservation-form.js`. No business rules, schema,
permissions or dependencies changed. Workspace build/check, 41 default backend tests,
19 UI utilities, 19 isolated reservation integration tests (179 assertions), Pint and
Blade compilation passed. Browser visual QA was not performed.

## Follow-up — Two-column reservation form

Create/edit pages now use two equal desktop columns: trip information on the left and
participant management on the right, with aligned card headers/icons and consistent
spacing. Smaller screens stack the cards into one column. Trip fields adapt from two
inner columns to one at narrower desktop widths; notes use the full trip-card width.
The shared sticky action bar spans both columns. New section labels are bilingual.
Changes are limited to the form Blade and the two reservations catalogs. Build/check,
41 default backend tests, 19 isolated reservation integration tests, Pint and Blade
compilation passed. No business or database behavior changed; no visual browser QA.

## Follow-up — Three-card participant entry workflow

The reservation page now has three cards: trip details and a single-participant entry
form side by side on desktop, followed by a full-width participant-details table. The
entry form supports a new minimal profile or scoped existing hiker. Add-to-list stages
one participant in the table and clears the editor; editing uses a separate draft copy
so cancelling an edit preserves the existing row. The table provides names, profile
source, leader selection and edit/remove actions, plus a count and empty state.

Only committed table rows become `participants[...]` submission fields. A pending
entry/edit must be added or explicitly cleared before saving the reservation, preventing
silent loss of typed input. List changes are persisted only with the reservation.
Stable client row IDs retain editing targets when another row is removed, and leader
indices stay valid. Canonical existing IDs prevent duplicate selection while preserving
large identifier strings. Backend validation, policies and minimal-profile semantics
remain authoritative and unchanged; no schema/dependency additions were made.

Main files: reservation form Blade, `reservation-form.js`, new pure
`reservation-participants.js`, bilingual reservations catalogs, and controller seed
serialization of hiker IDs as strings. Six participant-editor tests cover staged entry,
cancel/edit isolation, stable editing/leadership through deletion, canonical duplicates,
input/200-row limits and profile-source changes. UI utilities passed: **25 tests**.
Workspace build/check, 41 default backend tests, 19 isolated reservation integration
tests (179 assertions), Pint and Blade compilation passed. No direct browser visual QA.

## Follow-up — Participant telephone and email

The participant entry card now accepts optional phone and email alongside the name.
They are carried through staged entry, edit/cancel, hidden submission rows, draft reload
and the participant tables on both the form and reservation detail. Phone uses a string
of at most 40 characters (preserving leading zeros/international prefixes); email uses
RFC-format validation and a 255-character ceiling. Blank contact values become null.
The existing hikers columns are reused; no migration or dependency was added.

New-profile contacts are saved in the reservation transaction. Existing shared profiles
remain read-only: their phone/email are returned by the already-authorized scoped hiker
options and shown in the editor/table, but are excluded from existing-profile submission.
The server rejects nonblank contact or name overrides paired with an existing hiker ID.
Hiker search stays scoped; there is no global contact search or profile-edit endpoint.
Audit payloads remain restricted to controlled fields and contain neither contact value.

Main files: ReservationInput/ReservationAdministration, reservation controllers/options,
participant editor/state JS, form/detail Blade, bilingual reservations labels and related
PHP/UI tests. Contact-only pending input also triggers the unsaved-entry guard; invalid
contact feedback focuses the relevant editor field.

Verification passed: workspace build/check, 42 default backend tests (122 opt-in skipped),
**164 isolated MariaDB tests / 3,145 assertions**, **27 UI tests**, Pint and Blade
compilation. Coverage includes optional/invalid contacts, persistence, reload/display,
read-only shared profiles, scoped exposure and absence from audit payloads. No direct
browser visual QA was performed.
