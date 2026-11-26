# Basecamp Management System

Phase 2 database foundation: Laravel administration/API and a separate Next.js public frontend.

See the [database schema](docs/database/schema.md), [relationships](docs/database/relationships.md),
[business rules](docs/database/business-rules.md), [ERD](docs/database/erd.md), and
[Phase 2 verification](docs/database/verification.md).
See [architecture](docs/architecture.md), [verification results and commands](docs/verification.md), and [agent rules](AGENTS.md).

## Requirements

- PHP 8.5 CLI with Laravel extensions including PDO MySQL, mbstring, XML, curl, zip, and intl.
- Composer 2, Node.js 24, pnpm 11.2.2, Docker Engine/Desktop with Compose v2 or later.
- Available ports: 3000 (Next.js), 8000 (Laravel), 5173 (Vite), 3307 (MariaDB).

## First-time setup

Run from the repository root:

```sh
cp .env.example .env
cp apps/backend/.env.example apps/backend/.env
cp apps/frontend/.env.example apps/frontend/.env.local
```

The existing backend uses the developer-configured DBngin MariaDB connection. Preserve
its `.env` values and credentials. The root Compose configuration is an optional
Phase 1 setup for a new checkout; do not start it as a replacement for existing DBngin.

For a new optional Compose setup only, set distinct random `DB_PASSWORD` and
`DB_ROOT_PASSWORD` values in root `.env`.
Copy the same application `DB_PASSWORD` into `apps/backend/.env`. Do not use the
root database account for Laravel. If changing database name, user, or port,
update both files. Secrets must stay out of version control.

```sh
pnpm install --frozen-lockfile
composer --working-dir=apps/backend install
cd apps/backend
php artisan key:generate
cd ../..
pnpm build:backend
```

Database migrations are now provided, but were not applied because the configured
host could not resolve during implementation. Before applying them:

```sh
cd apps/backend
php artisan db:show --counts
php artisan migrate:status
```

Only continue once connectivity works and the existing table state is reviewed. On
a verified empty database (or one with only compatible applied migrations), run
`php artisan migrate`, then `php artisan db:seed`. Do not use `migrate:fresh`,
`db:wipe`, or schema resets. MariaDB DDL is not transactional: review partial
migration failures before retrying. See the database verification guide for details.

## Development

Use three terminals from the root:

```sh
pnpm serve:backend
pnpm dev:backend
pnpm dev:frontend
```

Open Laravel at http://localhost:8000 and Next.js at http://localhost:3000.
Laravel health is http://localhost:8000/up. The Vite server provides backend
assets and hot reload; after stopping it, use `pnpm build:backend` for static assets.
The administration page is a public foundation placeholder with an Alpine toggle;
authentication and real admin routes arrive later.

```sh
pnpm db:down
```

This stops MariaDB while preserving its volume. Database credentials are applied
when the volume is first initialized; changing `.env` does not rotate existing users.
Do not delete the volume unless its data is disposable.

## Checks and builds

```sh
pnpm build
pnpm check
pnpm test:backend
cd apps/backend
composer validate --strict
vendor/bin/pint --test
```

Tests use array sessions/cache and keep the existing MariaDB configuration. No
SQLite substitution or schema reset occurs. Ten database integration tests are
explicitly gated. After reviewing the database and applying migrations, run:

```sh
cd apps/backend
BASECAMP_RUN_DB_TESTS=1 php artisan test --filter=MariaDbIntegrityTest
```

These tests roll back fixture writes, but consume auto-increment IDs. They never
apply or drop schemas. Use a reviewed development database only. The regular suite
still checks model relationships, SQL compilation, privacy, and validation offline.
Tests need backend assets built.

Applications can be built independently from the root:

```sh
pnpm build:backend
pnpm build:frontend
```

Or use `pnpm build` from either application directory after workspace installation.
PHP installation and tests do not depend on the Next.js application. Next.js has
no database credentials and requires no backend connection to build the public portal.
To run the frontend production build: `pnpm --filter @basecamp/frontend start`.

## Environment and scope

`BASE_DOMAIN` / `NEXT_PUBLIC_BASE_DOMAIN` configure the wildcard domain.
`BACKEND_API_URL` is the server-only URL used for public Laravel API calls.
Phase 7 resolves public basecamps from the request hostname. Only non-secret settings may use
`NEXT_PUBLIC_`. Configure Laravel settings via `config/`, rather than calling `env()`
from application logic.

Phase 2 includes schema, Eloquent models, factories, and seeders only. No CRUD UI,
workflow services, wildcard proxy, or authentication flows are included. Laravel owns all future database and business logic. No Livewire,
React, or Vue is installed in the backend.

If pnpm reports a macOS keychain error, run it in a normal terminal with keychain
access. If Docker cannot connect, start Docker Desktop and check socket access.
This directory initially had no Git metadata; initialize a repository separately
before committing, and confirm `.env` files remain ignored.

## Phase 7 — Public portal

Per-basecamp public pages include profile/contact, active trails, GPX maps and
elevations, quota information, closures, and regulations, in Indonesian/English.
Run `pnpm serve:backend` and `pnpm dev:frontend`, then open
`http://batur-toya-bungkah.localhost:3000` or another existing active basecamp subdomain.
Local hostname aliases must match the backend configuration. Accounts, booking,
payments, and check-in remain subsequent milestones.
See [Phase 7 report](docs/phase-7-report.md) for API boundaries and validation.

Basecamp photos can be managed from the admin basecamp Detail/Edit page via
**Photo gallery**. The public portal displays the scoped gallery and lightbox.
Photo uploads use Dropzone.js and AJAX with previews/progress and in-place list
refresh; limits remain 3 photos per upload, 2 MiB each and 20 per basecamp.
See [gallery report](docs/basecamp-gallery-report.md) for upload limits, migration,
runtime requirements and test coverage.

## Phase 6 — Reservation administration

Admin reservations support individual/group drafts, atomic quota confirmation,
pre-departure cancellation, status history and scoped participant selection.
See [Phase 6 report](docs/phase-6-report.md) for permissions, rules and test results.
Register permission definitions without altering role grants using:

```sh
cd apps/backend
php artisan basecamp:register-reservation-permissions
```
