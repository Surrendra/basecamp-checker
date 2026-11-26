# Public frontend

Next.js App Router, TypeScript, and Tailwind CSS. Follow the [root setup guide](../../README.md).

From this directory after workspace installation:

```sh
pnpm dev
pnpm build
pnpm start
pnpm lint
pnpm typecheck
```

Laravel owns all database access and business logic. The public portal resolves
the basecamp from the request hostname and fetches Laravel's public API on the
server, without caching tenant responses. `BACKEND_API_URL` stays server-only.

Run `pnpm serve:backend` and `pnpm dev:frontend` from the repository root. In local
development, open `http://batur-toya-bungkah.localhost:3000` (or an existing active
basecamp's subdomain). The local alias must match Laravel's `PUBLIC_LOCAL_DOMAIN`.
Unknown, reserved, and inactive basecamps are unavailable.

The portal includes profile, trails, GPX maps and elevations, informational quotas,
closures, regulations, and Indonesian/English UI. Booking, payments, accounts,
and check-in are deferred. See [Phase 7 report](../../docs/phase-7-report.md).

`pnpm test` runs hostname validation tests using Node 24.
