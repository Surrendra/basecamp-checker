# Phase 7 — Public basecamp portal

## Delivered scope

Next.js now serves a public portal for each active basecamp under its subdomain.
The portal includes a mountain illustration, basecamp profile and contact details,
active trails, GPX exploration, elevation profile and gain/loss where available,
daily quota information, upcoming/active closures, and effective regulations.
The interface supports Indonesian and English and responsive layouts.

GPX exploration offers topographic, satellite, and offline route-diagram modes.
Provider attribution is retained; network tile failure has a retry and diagram
fallback. GPX gaps remain separate. Elevation totals use raw GPX readings and may
reflect GPS noise. No coordinates, contact information, quotas, or opening hours
are invented when records lack them.

Self registration, participant accounts, online booking, SIMAKSI payments, digital
tickets, check-in, and check-out remain later milestones. Coming-soon notices do
not initiate transactions. Existing administration workflows remain in Laravel.

## API and tenant boundaries

- `GET /api/public/basecamp`
- `GET /api/public/trails/{trail}`
- `GET /api/public/trails/{trail}/availability?from=YYYY-MM-DD&days=7`

The contract is [public-portal.yaml](api/public-portal.yaml). Laravel resolves a
strictly validated hostname from `X-Basecamp-Host`, falling back to the request
host. Next.js sends the incoming `Host` to a fixed server-configured backend URL.
Forwarded-host headers and client basecamp IDs do not select a tenant. Reserved,
unknown, inactive, malformed, and nested subdomains are rejected. Active mountain
status is also required. Trail queries are scoped to the resolved basecamp.

This header selects publicly accessible information; it is not authentication or
authorization for future private endpoints. No public write endpoints were added.
Responses are private/no-store and rate limited to 60 requests per minute under
Laravel's default throttle identity. Production reverse-proxy/client-IP handling
and the aggregate traffic of a server-rendering frontend require deployment review.

Response fields are explicitly selected. Personal participant data, administrative
settings, file paths, GPX source XML/metadata, and internal exception details are
excluded. Only parsed route geometry and elevation statistics leave the backend.
API errors use safe responses, including when application debug is enabled.

Active trail descriptions, public profile fields, effective regulation content,
and closure reasons are treated as publishable content. Staff should use those
fields for public notices and avoid internal/private notes. There is no new
publication approval workflow in this milestone.

Regulations select the latest currently effective version per code. Quotas use
Asia/Makassar departure dates and count participants in confirmed, in-progress,
and completed reservations. Missing quota is distinct from configured zero.
Closure intersection is informational: displayed capacity never guarantees that
a trip can be booked. Queries accept up to 31 days with the starting date between
today and 90 days ahead. Existing confirmation rules remain authoritative.

## Local use and deployment prerequisites

Run the existing configured MariaDB, then from the root:

```sh
pnpm serve:backend
pnpm dev:frontend
```

Open `http://batur-toya-bungkah.localhost:3000`, or replace `batur-toya-bungkah` with an existing
active basecamp subdomain. Local development uses `PUBLIC_LOCAL_DOMAIN=localhost`;
Laravel permits this alias only in local/testing environments. Production
hostname resolution uses matching `BASE_DOMAIN` / `NEXT_PUBLIC_BASE_DOMAIN`.
The frontend's server-only `BACKEND_API_URL` defaults to
`http://127.0.0.1:8000/api`. Preserve the original host through the production
reverse proxy, configure wildcard DNS/TLS, and provide backend connectivity.
Local aliases are disabled by default in production Next.js builds.

No migrations, destructive resets, role grants, production seeders, or changes
to existing `.env` files were made. Only blank-secret examples were extended.
Leaflet and its TypeScript definitions were added to the public frontend to
support interactive maps, using the same map library as the administration UI.
Third-party map tiles require internet and retain their provider terms/credits.

## Principal changed files

- Backend: `routes/api.php`, `bootstrap/app.php`, `config/basecamp.php`,
  `app/Services/PublicPortal/`, public controller and availability Form Request.
- Frontend: `src/app/`, `src/components/`, `src/lib/`,
  `public/mountain-landscape.svg`, package manifest and workspace lockfile.
- Tests: `PublicHostnameTest.php`, `PublicPortalTest.php`, frontend hostname tests.
- Documentation: API contract, this report, architecture and setup guides.

## Validation

- `pnpm build`: passed for both applications.
- `pnpm check`: lint and TypeScript passed.
- Frontend hostname tests: 2 passed.
- `pnpm test:backend`: 44 passed, 128 database tests skipped by default.
- Opt-in existing MariaDB test database: 172 passed, 3,215 assertions, using
  guarded transaction-only fixtures. No development reference records changed.
- Backend UI tests: 27 passed.
- `vendor/bin/pint --test` and `php artisan view:cache`: passed.
- Postman OpenAPI syntax lint: no issues. Authenticated governance lint was not
  run because the local Postman CLI has no authenticated session.
- Live local Next.js → Laravel requests rendered an existing basecamp profile
  and an English GPX trail page with map, quota, and elevation content.
- Stopping the temporary API server produced the safe unavailable message with
  no stale basecamp profile rendered.
- Visual browser verification remains outstanding: the browser access host was
  unavailable. HTTP/render checks do not establish mobile layout or tile rendering.

Temporary verification servers were stopped after the checks. No site was
published or deployed.


## Basecamp carousel master data — 1 December 2026

The administration sidebar now includes **Basecamp carousel** under master data.
The listing uses the existing basecamp view permission and assignment scope;
mutations require the basecamp update policy, rechecked inside transactions.
Each basecamp has its own upload, caption, sort order, active flag, and delete
controls. Up to 20 images are allowed, with up to 3 per upload. Image limits and
EXIF stripping reuse the existing gallery image processor. Carousel records and
private files are separate from gallery photos. New images are active by default.

The public profile adds `carousel`; the homepage hero consumes it instead of
`gallery`. Only active slides and hostname-owned images are public. If no active
slides exist, the illustration remains visible. Existing gallery photos are not
automatically copied or published as carousel slides. `docs/api/public-portal.yaml`
documents the additive profile field and image endpoint. No new dependencies.

Migration `2026_12_01_000012` was reviewed with `migrate --pretend`, then applied
to the existing development MariaDB database and the isolated test database.
No database resets or `.env` edits were performed. Build, lint/typecheck, Blade
compilation, Pint, and JavaScript suites passed. The transaction-only MariaDB
suite passed all 190 tests (3,566 assertions), including carousel ordering and
scoped-listing regressions. Default backend tests: 47 passed, 143 opt-in tests
skipped. JavaScript suites: 36 backend UI tests and 2 frontend hostname tests
passed. The OpenAPI YAML parses successfully; Postman CLI lint could not run
because the local process exits with `SecItemCopyMatching failed -50`. Browser
visual verification remains outstanding.


Carousel upload limits now allow 10 MB per image (3 images per batch). Gallery
images retain their 2 MB application limit. The shared upload widget accepts a
carousel-only size setting; dimensions and re-encoding rules are unchanged.
`pnpm serve:backend` and Composer dev use `scripts/serve-backend.sh`, which adds
`infra/php/uploads.ini` after the existing PHP scan directory: 10 MB per file,
32 MB per request. Restart running servers to pick up these settings. External
PHP-FPM/web servers need equivalent upload and request-body limits.

Carousel source images now permit up to 6,000 pixels per side and 24 megapixels
within the 10 MB file limit, accommodating 6,000 × 4,000 landscape photographs.
Stored images remain capped at 2,000 pixels on the longest side. Gallery source
limits remain unchanged.
