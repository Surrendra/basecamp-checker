# Local master-data replacement plan

Prepared and executed 26 November 2026 after the user explicitly approved deleting
the linked demo reservation and its participant/status history.

## Current database inventory

| Data | Count | Proposed treatment |
| --- | ---: | --- |
| Mountains | 4 | Replace with 3 documented Bali mountains |
| Basecamps/access points | 7 | Replace with 5 documented Bali access points |
| Hiking trails | 2 | Replace fictional routes with sourced trail names |
| Inspection catalog items | 6 | Remove demo catalog; no operator-specific replacement without evidence |
| Basecamp settings | 2 | Remove demo branding/settings |
| Basecamp staff assignments | 2 | Remove obsolete assignments; do not grant new access implicitly |
| Reservations | 1 | Requires explicit decision: delete demo transaction or retain/archive its parents |
| Reservation participants | 1 | Same decision as reservation |
| Reservation status events | 1 | Same decision as reservation; historical rows otherwise preserved |
| Hikers | 1 | Preserve unless separately authorized; identity/contact data is not master geography |
| Users | 2 | Preserve accounts, credentials and existing roles |
| Audit events | 12 | Preserve historical events |

Quotas, closures, regulations and sanction-rule tables are currently empty.
Authorization definitions, role grants, violation-type definitions, migration
history and application secrets remain unchanged. Counts must be rechecked inside
the replacement transaction before execution. A changed dependency graph must
abort the operation, rather than disabling foreign keys or expanding deletion.

## Replacement dataset

Continue the existing curated Bali scope described in
[bali-seed-data.md](bali-seed-data.md): Gunung Agung, Gunung Batur and Gunung Abang.
The five access points are Pengubengan Besakih, Pasar Agung Sebudi, Toya Bungkah,
Pura Jati, and Suter/Gunung Abang. These are geographic access names, not claims
of affiliation with a verified operator business.

Trail records will identify the corresponding documented access routes. Do not
invent route lengths, GPX geometry, precise coordinates, quotas, prices, contacts,
opening hours, current closures, local regulations or sanctions. Leave unknown
nullable fields empty and operational tables unconfigured. Administrative active
status means record visibility, not confirmation that hiking is currently open.

Sources rechecked for access names on 26 November 2026:

- [Karangasem Regency: established Gunung Agung climbing posts](https://v2.karangasemkab.go.id/index.php/baca-artikel/100/Dresti-Yasa-dari-Hobi-Menjadi-Pemandu-Mendaki-Gunung)
- [Kemenpar travel-pattern publication: Gunung Batur routes](https://elibrary.kemenpar.go.id/storage/app/uploads/public/668/235/1e7/6682351e7fe82601796019.pdf)
- [Sisparnas: Pendakian Gunung Abang and Suter address](https://sisparnas.kemenpar.go.id/p/14599)

Existing elevation provenance remains in the Bali source document. The BPS source
returned HTTP 403 during this recheck; do not describe that elevation as newly
reverified. Existing synthetic GPX files must not be attached to these real routes.

## Execution boundary

Use a targeted local-only transaction and keep foreign-key checks enabled.
Do not use migrate:fresh, db:wipe, truncate, reset migrations, or change `.env`.
Prepare a private local recovery export before approved deletion, without printing
personal data or credentials. Confirm operational-deletion scope first; the
request to replace master records does not itself authorize deleting a reservation.
Run relevant automated checks and verify final counts and tenant ownership.

## Execution result

The replacement was first verified in a rolled-back transaction, then committed
in the existing local DBngin MariaDB database. All foreign-key checks remained
enabled; no schemas, migrations, secrets, or role grants were changed. A private
snapshot was verified by SHA-256 before deletion at:

`apps/backend/storage/app/private/backups/master-replacement-20261126-032843-77fa24/database-before.json`

The directory is mode 0700 and the snapshot is mode 0600. It contains sensitive
recovery data and must not be committed or served publicly. GPX source files were
left private for recovery; their former demo route records were removed and none
of these files was attached to a real trail.

Final counts: 3 mountains, 5 basecamps, 5 trails, no reservations, participants,
reservation status logs, demo inspection items, demo settings or obsolete staff
assignments. All five routes have null distance and GPX path and no quota entries.
The 2 login accounts, role grants, 1 existing hiker profile and 12 audit events
were retained. The hiker was outside the authorized master/transaction deletion;
no identity or contact details were copied into reference data.

Two audit events referenced deleted basecamps through a restrictive foreign key.
This one-off reviewed maintenance operation cleared only their `basecamp_id`;
their IDs, actors, timestamps, subjects and payloads were preserved byte-for-byte.
The recovery snapshot retains their original basecamp references and original
master rows. This was an explicit query-builder maintenance exception to normal
append-only model protection, not a new application writer or mutable audit API.

Subdomains now available: `agung-pengubengan`, `agung-pasar-agung`,
`batur-toya-bungkah`, `batur-pura-jati`, and `abang-suter`. New staff access is not
granted implicitly; use the existing authorized administration workflow to assign
staff to the replacement records. Super-administrator access is unchanged.

Code changes extend `BaliMasterDataSeeder` with sourced, repeatable trail records
and add regression coverage to `MariaDbIntegrityTest`. Default seeding still does
not delete or overwrite records. The destructive operation used a temporary,
inventory-guarded script rather than installing a reusable reset command.

Validation after replacement: `pnpm build`, `pnpm check`,
`pnpm test:backend` (44 passed, 129 opt-in skips), and
`vendor/bin/pint --test` passed. The full guarded isolated MariaDB suite passed
173 tests with 3,241 assertions. A separate read-only count check confirmed the
committed development data and absence of demo basecamps or GPX references.
