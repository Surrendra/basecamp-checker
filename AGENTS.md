# Basecamp Management System

## Technology Stack

- Monorepo: pnpm workspace
- Backend: Laravel, Blade, Alpine.js, Tailwind CSS
- Frontend: Next.js App Router, TypeScript, Tailwind CSS
- Database: MariaDB
- API: Laravel REST API
- Authentication: Laravel Session and Sanctum

## Mandatory Rules

1. Do not install or use Livewire.
2. Do not use React or Vue in the Laravel backend.
3. Next.js is only used for the public frontend.
4. Laravel owns all business logic and database access.
5. Use English for tables, columns, classes, and API fields.
6. Use snake_case for database columns.
7. Use Form Requests for Laravel validation.
8. Use Policies or Gates for authorization.
9. Use Services or Actions for complex business logic.
10. Use database transactions for critical operations.
11. Follow existing project conventions.
12. Do not modify unrelated modules.
13. Do not introduce new dependencies without justification.
14. Add automated tests for new business rules.
15. Never commit credentials or secrets.

## Multi-Basecamp Architecture

- One database for all basecamps.
- Each basecamp has a unique subdomain.
- Wildcard domain: \*.BASE_DOMAIN
- Reserved subdomains: admin, api, www.
- Public frontend resolves basecamp from hostname.
- All scoped data must respect basecamp ownership.
- Never trust basecamp_id supplied by clients without authorization.

## Reservation Rules

- Support individual and group reservations.
- Each participant has independent attendance status.
- Group check-in must be atomic.
- Individual check-out must be supported.
- Check-out requires appropriate inspection verification.

## Hybrid Waste Inspection

- Personal items belong to reservation participants.
- Shared items belong to reservations.
- Shared items have assigned custodians.
- Custody transfers must be logged.
- Inspection discrepancies require staff review.
- Sanctions must not be issued automatically.

## Agent Workflow

1. Inspect existing code before editing.
2. Explain the implementation plan.
3. Implement only the requested milestone.
4. Run relevant tests and static checks.
5. Report changed files and test results.
6. Document unresolved decisions.

## Foundation Commands and Boundaries

- `apps/backend`: Laravel administration, REST API, and all database access.
- `apps/frontend`: public Next.js frontend only.
- `packages`: optional shared TypeScript code; no database access.
- `infra/compose.yaml`: local MariaDB; applications run on the host.
- Use pnpm 11 with Node 24; do not create npm/yarn lockfiles.
- Install PHP dependencies with Composer in `apps/backend`.
- Run `pnpm build`, `pnpm check`, `pnpm test:backend`, and backend `vendor/bin/pint --test` for relevant changes.
- Phase 1 contains no schema migrations, tenant resolution, authentication flows, or business modules.
- Keep `.env` files ignored; commit only blank-secret `.env.example` files and dependency lockfiles.

## Phase 2 Database Foundation

- Database design and models are documented in `docs/database/`.
- Preserve the developer's existing DBngin MariaDB `.env`; do not substitute Docker or SQLite.
- Verify connectivity and inspect database/migration status before applying migrations.
- Never use `migrate:fresh`, `db:wipe`, or destructive resets.
- Default tests do not connect to the database. `BASECAMP_RUN_DB_TESTS=1` enables transaction-only integration tests after migrations have been reviewed and applied.
- Historical events and versioned definitions use append-only model protection; bulk/raw writes bypass it.
- Database constraints do not replace future authorization and workflow services.
