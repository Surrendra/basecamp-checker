# Bali master-data seed references

The development dataset now uses three real Bali mountains and five documented
climbing posts/trailheads, represented by the application's `basecamps` model.
These names describe real access locations, not verified registered businesses or
claims of ownership/operator affiliation. This is a curated starter dataset, not
an exhaustive inventory of Bali mountains or basecamp operators.

## Data and provenance

References checked on 24 November 2026:

| Mountain | Elevation used | Seeded basecamp/access-point names |
| --- | --- | --- |
| Gunung Agung | 3,014 m | Pos Pendakian Pura Pengubengan Besakih; Pos Pendakian Pura Pasar Agung Sebudi |
| Gunung Batur | 1,717 m | Titik Pendakian Toya Bungkah; Titik Pendakian Pura Jati |
| Gunung Abang | 2,152 m | Pendakian Gunung Abang |

Sources:

- [ESDM reference book, Bali volcano table](https://migas.esdm.go.id/uploads/perpustakaan/ACUAN-LEBARAN-17-.pdf)
  supplies Agung 3,014 m and Batur 1,717 m. Other publications use different Agung
  heights; this seed follows this source rather than mixing summit measurements.
- [BPS mountain-height table](https://jembranakab.bps.go.id/id/statistics-table/1/MTM3IzE%3D/-nama-nama-gunung-dan-tingginya-dirinci-menurut-kabupaten-kota-di-provinsi-bali.html)
  lists Abang at 2,152 m. Other references round/use 2,151 m.
- [Karangasem Regency: Dresti Yasa, climbing guide](https://v2.karangasemkab.go.id/index.php/baca-artikel/100/Dresti-Yasa-dari-Hobi-Menjadi-Pemandu-Mendaki-Gunung)
  identifies Pengubengan Besakih and Pasar Agung Sebudi among established climbing
  posts. The source was indexed, but direct retrieval encountered a redirect loop.
- [Kemenpar travel-pattern publication](https://elibrary.kemenpar.go.id/storage/app/uploads/public/668/235/1e7/6682351e7fe82601796019.pdf)
  identifies Toya Bungkah and Pura Jati as Batur climbing access routes.
- [Batur operator's starting-point description](https://www.mt-batur.com/starting-point/)
  corroborates Toya Bungkah and the starting point near Pura Jati. The seed uses
  geographic access-point names rather than inventing a specific operator basecamp.
- [Sisparnas Kemenpar: Pendakian Gunung Abang](https://sisparnas.kemenpar.go.id/p/14599)
  supplies the attraction name and Jalan Raya Kintamani, Desa Suter Abang Batu
  Dinding address. Its published individual contact details were not copied.

Addresses are area-level location descriptions, not verified street-level facilities.
Mountain descriptions are short editorial summaries based on those locations.
No live opening status, safety advisory, permit availability, operator contact,
climbing quota, or exact basecamp coordinate is asserted.

## Application-only defaults

- Codes beginning `BALI-` and all subdomains are locally chosen application IDs;
  they are not official codes, domains, or ownership claims.
- Latitude, longitude and contact phone remain null until verified by an administrator.
- `daily_capacity=0` means unconfigured in this seed. The non-null schema requires a
  value; zero is not a sourced real-world capacity or a future unlimited-quota rule.
- `status=active` enables the master record in the application. It is not a statement
  that a volcano, trail or basecamp is currently open/safe. Phase 4 status semantics
  remain unchanged.
- Five sourced trail/access-route names are now generated, one per access point.
  Distances and GPX paths remain null. No quotas, inspections, settings, users,
  role grants or assignments are generated.

## Execution and preservation

`DevelopmentSeeder` delegates to `BaliMasterDataSeeder`, which permits only local
and testing environments and wraps all inserts in one transaction. Natural codes
use `firstOrCreate`, so reruns do not duplicate data or overwrite administrator
edits. A code attached to the wrong mountain aborts the transaction rather than
moving an existing basecamp. A conflicting unique subdomain likewise fails without
silently taking over another record.

```sh
cd apps/backend
php artisan db:seed --class=BaliMasterDataSeeder
```

The existing DBngin connection was checked with `migrate:status` (all nine migrations
already applied). No migrations/reset or `.env` changes are required. Execute this
specific seeder rather than AuthorizationSeeder/DatabaseSeeder when only updating
reference data, to avoid restoring unrelated baseline role grants.

Originally, old `DEMO-*` rows and existing assignments/history were retained.
On 26 November 2026 the user explicitly authorized replacement of master records
and deletion of the linked demo reservation. See the execution record in
[master-data-replacement-plan.md](master-data-replacement-plan.md).
Future default
development seeding creates the Bali dataset instead of new fictional mountains,
basecamps and inspection catalog entries. Test factories remain fictional
and isolated from real-world reference records.

## Execution results

The dedicated seeder was successfully applied to the existing local database on
24 November 2026. Read-only verification confirmed 3 Bali mountain records and 5
Bali basecamp/access-point records. No fictional records were deleted or renamed.

- Full isolated MariaDB suite: 113 passed, 2,286 assertions.
- Default suite: 24 passed; 89 opt-in tests skipped, no database connection required.
- UI utility tests: 11 passed.
- `pnpm build`, `pnpm check`, and backend Pint: passed.
- Added integration coverage checks repeatability, preservation of administrator
  edits, unknown-field defaults, and rollback on conflicting parent ownership.
- No browser visual check was performed for this data-only change.
