# Architecture

Phase 2 database design supersedes the Phase 1 persistence boundary below. See
[database schema](database/schema.md) and [business rules](database/business-rules.md).
The developer now uses DBngin MariaDB; its existing configuration is authoritative.
Phase 1 Docker infrastructure is retained but was not used during Phase 2.

## Phase 1 structure

```text
apps/
  backend/       Laravel 13, Blade, Alpine.js, Tailwind CSS 4, Vite
  frontend/      Next.js 16 App Router, TypeScript, Tailwind CSS 4
packages/        Reserved for useful shared TypeScript packages
infra/
  compose.yaml   Local MariaDB 11.8 with persistent storage
docs/           Architecture and verification notes
```

Applications run on the host during development; Docker Compose runs MariaDB.
There is no deployment topology or production reverse proxy in this milestone.
Each application has its own build command; neither imports the other's source.
The root pnpm workspace owns one JavaScript lockfile. Composer dependencies and
its lockfile belong to the backend. Node 24 and pnpm 11 are the local baseline.
The Composer lockfile was resolved with PHP 8.5; use PHP 8.5 to reproduce it.

## Responsibilities

Laravel owns administration, REST API contracts, validation, authorization,
business rules, transactions, and all database access. Administrative views use
Blade and Alpine.js; React, Vue, and Livewire must not be used in Laravel.
Next.js uses React only for the public frontend and will consume Laravel APIs.
Shared TypeScript packages may contain contracts or utilities, never database access.
Alpine.js is the only additional runtime dependency introduced for backend UI behavior.
No auth starter kit, component library, state library, or workspace task runner is needed.

## Multi-basecamp design for later phases

One MariaDB database will contain mountains and basecamps. Each basecamp has a
unique subdomain beneath `BASE_DOMAIN`. `admin`, `api`, and `www` are reserved.
Laravel administration will manage subdomains. The public frontend will resolve
basecamp context from the request hostname and ask Laravel for authorized data.
Laravel must independently resolve and enforce basecamp ownership on every scoped
operation; a client-provided basecamp ID is never sufficient authorization.

Hostname resolution, domain normalization, trusted proxy handling, tenant middleware,
and ownership policies are not implemented yet. Production requires wildcard DNS,
TLS, and a reverse proxy that sends admin/API hosts to Laravel and public hosts to
Next.js. The local foundation uses localhost ports and does not simulate wildcard routing.

## Persistence and configuration

MariaDB binds only to loopback on port 3307 by default. Docker uses internal port
3306. A named volume retains data across container restarts. Compose requires
nonempty application and root passwords. Secrets belong in ignored local environment
files or a deployment secret store; examples contain no passwords or app key.
Both root and backend environment files must use matching database settings.
Laravel uses file sessions/cache and synchronous queues, so no infrastructure tables
are needed to render the foundation. There are no migrations in Phase 1. Stock user
model/factory scaffolding remains unused; authentication and Sanctum are deferred.
The `/up` endpoint verifies Laravel boot, not database availability.

## Decisions deferred

- Business schema, tenant resolution and authorization policies.
- Session/Sanctum authentication, CSRF and CORS configuration across subdomains.
- Reservation, attendance, custody, inspection, and review workflows.
- Production containers, reverse proxy, wildcard DNS/TLS, and deployment secrets.
- API contracts and shared TypeScript types once real consumers exist.

No business rules or business database tables are implemented in this phase.

## Phase 7 update — public portal

The foundation description above records Phase 1. Subsequent database,
administration, and reservation phases are documented in their phase reports.
Phase 7 introduces a real Next.js public consumer of Laravel's REST API.
Next.js validates the incoming hostname and forwards it to Laravel using
`X-Basecamp-Host`; Laravel independently validates the configured domain and
loads an active basecamp with an active mountain. Every public trail query is
scoped to that basecamp. Neither layer trusts forwarded-host headers.

The API publishes selected profile, trail, parsed GPX, quota, closure, and
effective regulation fields. Database access and quota calculation remain in
Laravel. Tenant responses are not cached. The frontend contains no database
credentials or direct database access. Public hostname selection conveys no
authority over private resources. Reservation creation, account authentication,
payment, and attendance APIs are outside this public-read milestone.

See [Phase 7 report](phase-7-report.md) and
[public API contract](api/public-portal.yaml) for scope and operational limits.
