# Database rules and application responsibilities

## Enforced in the database

- Unique basecamp codes/subdomains; lowercase DNS labels of at most 63 characters.
  System labels `admin`, `api`, `www`, `mail`, `static` are rejected by CHECK.
- Reusable `App\Rules\BasecampSubdomain` performs format/reserved-name validation.
  Future Form Requests must also use `Rule::unique('basecamps', 'subdomain')`, with
  an authorized model excluded for updates. DB uniqueness remains authoritative.
- Unique user email, role/permission names, role/user and staff/basecamp pairs.
- Unique trail code per basecamp; one quota per trail/date; nonnegative unsigned capacity.
- Valid geographic ranges, nonnegative distances/quantities, increasing closure,
  reservation, regulation, and sanction-rule effective windows.
- Unique reservation code and hiker within a reservation. All required relationships
  use foreign keys. Composite FKs prevent crossing basecamp/reservation boundaries.
- Attendance status vocabulary; checked_out requires verifier and verification timestamp.
- Item ownership: personal records require a participant, shared records have no
  personal owner. Both belong to a reservation and a basecamp-matching item catalog.
- Shared custody has one assignment per record, belongs to the same reservation,
  and current custodian must be a participant of that reservation. Transfers must
  reference valid participants in the same reservation, with different source/destination.
- One observation per item per inspection; quantities are nonnegative DECIMAL.
  Inspection evidence can reference only a detail of its own inspection.
- Required verifier fields for completed inspections, reviewed violations and resolved
  discrepancies. Resolved shared custody requires an explicit staff resolution.
- Unique regulation code/version per basecamp and acceptance per participant/version.
- Sanction records refer to a violation for the same participant; issuer is required.
  Resolved/revoked sanctions and resolved incidents require staff, time, and notes.
- All parent deletion is RESTRICT, preserving historical references.

CHECK enforcement depends on MariaDB support and the server's check_constraint_checks
setting remaining enabled. Use a supported MariaDB version (10.11+ recommended).
The server version and constraint behavior still require live verification.

## Quantity and custody sources of truth

`inspection_items` is the catalog. `inspection_item_records` is the declared physical
item identity within a reservation. It snapshots name, category, and unit; it stores
no redundant expected/returned quantity. Personal ownership is fixed to one participant;
shared records belong to the group. Quantities exist only in `waste_inspection_details`.
A header provides stage, context, inspector, completion status, and time. Repeated
headers preserve inspection history. A personal header may target a participant;
a group header leaves participant null. Correction creates another inspection,
with the old header explicitly voided by an authorized workflow. Baseline selection
must be explicit when comparing check-in and checkout observations.

`shared_item_assignments` is the single current custodian and unresolved/resolved state.
`shared_item_custody_logs` preserves each transition, including the initial assignment
with a null source. Do not copy current custody into item records. Reconciliations
are the review state of an observation, not another quantity ledger. Evidence stores
private storage disk/path references and optional file integrity metadata, not public
URLs, file contents, or credentials. No upload or comparison service is implemented.

## Privacy and historical records

`hikers.identity_number` is nullable TEXT using Laravel's encrypted cast, and hidden
from array/JSON serialization. Never compare or search ciphertext as a stable identity
key; Laravel encryption is randomized. An identity number is not required to create
a profile. Identity hashing/deduplication, restricted access, key rotation, retention,
and legal collection basis require a later explicit policy. No real identity data is seeded.
Keep APP_KEY in a secret store; losing it makes existing identity ciphertext unreadable.
Encryption does not replace authorization or backup security.

`AuditValues` accepts only scalar values for status, attendance_status, daily_capacity,
reservations_enabled, version, and severity. Passwords, tokens, identity/contact data,
arbitrary nested payloads, and full request/model serialization are rejected. Audit
writers must use controlled action/subject identifiers and never put secrets into them.
Direct SQL and query-builder writes bypass casts, so future audit writing must use the
model or an equally strict approved writer. No generic audit observer is enabled.

Status/check/custody logs, acceptances, audit logs, regulation versions, and sanction
rule versions use the `AppendOnly` Eloquent trait to reject model updates/deletes.
Create a new event/version rather than editing one in place. Version rows must set
any known effective end at insertion; retroactive window corrections require a
separately reviewed history-preserving design. Bulk updates, deletes, or raw SQL bypass
model events; production DB permissions and reviewed writers must protect these tables.
Sanctions store a required JSON rule snapshot so their issued terms survive rule evolution.
Catalog mutations must not rewrite item snapshots. Inspection details must become immutable
once their header is completed; enforcement belongs to the future inspection service.

## Required validation in later services — not implemented in Phase 2

1. Resolve the basecamp server-side; intersect role permissions with authorized
   mountain/basecamp assignments. Global role grants are not automatically tenant access.
   There is no authorization middleware, Policy/Gate, or Sanctum integration yet.
2. Assign mountain-admin scope explicitly. Current user_basecamps covers staff assignments;
   a mountain-specific assignment design is unresolved. A user has global roles, so per-camp
   role differences also need a policy/schema decision before administrative CRUD.
3. Validate all status transitions, active/available basecamp/trail state, capacity,
   closure overlap, quota availability, and date/timezone semantics. Reservation type
   and participant count must agree. SQL cannot require at least one child participant.
4. Check quota atomically under locks. Group check-in must be one transaction locking
   the reservation and all affected participants. Shared operation UUID groups log rows.
   There is no group-check-in service yet.
5. Process self-checkout as a request, then verify completed checkout inspections,
   required regulations, discrepancy reviews, and unresolved shared custody before marking
   only that participant checked_out. Require an authorized staff verifier and timestamp.
6. Assignment must target a shared record (not a personal record). Create initial custody
   and its log atomically; transfer by locking the assignment and validating its current
   holder, then update current custody and append exactly one log in a transaction.
   MariaDB cannot enforce a conditional FK to ownership or require a matching child log.
7. Reject transfers to checked-out/cancelled participants and block participant checkout
   if ANY unresolved assigned shared item remains. This cross-table condition is not
   guaranteed by a CHECK or by the Eloquent scope.
8. A personal inspection must observe that participant's personal records; group/shared
   inspection must observe the appropriate reservation records. The same-reservation FK
   does not alone establish participant-level inspection ownership. Snapshot units must
   match the physical item throughout its history. Prevent duplicate declarations and
   define rounding, unit conversion, baseline selection, and partial-return handling.
9. Verify discrepancies with staff review. Quantity differences must never create a
   violation or sanction automatically. A sanction requires a verified violation,
   matching/effective rule, authorized staff approval, and a trustworthy terms snapshot,
   all in a transaction. No observer, trigger, or model hook issues sanctions.
10. Enforce regulation/rule version immutability on every write path, non-overlapping
    effective intervals, and effective version acceptance. Determine acceptance validity
    when a regulation changes between booking and check-in. Draft editing/publishing is
    deferred; version rows are append-only in this foundation.
11. Restrict hiker/emergency contact and evidence access, sanitize file paths, validate
    MIME/hash, apply retention rules, and redact logs and errors. A primary-contact boolean
    does not enforce only one primary contact; the future profile writer must do so.
12. Completion state, issuer authority, audit coverage, append-only writers, data retention,
    and incident severity transitions need Policies/Form Requests and services in Phase 3+.

No reservation, check-in, checkout, custody, reconciliation, or sanction workflow is
implemented in this milestone. Database checks are safety rails, not complete workflows.

Later milestones added draft/confirm/cancel reservations and walk-in check-in with
staff-verified check-out; see `docs/hiker-attendance.md`.
