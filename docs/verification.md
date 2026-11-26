# Phase 1 verification

Verified on November 23, 2026 (Asia/Makassar).

## Environment and resolved versions

- Initial repository: AGENTS.md only, no Git repository metadata.
- PHP 8.5.0, Composer 2.8.12, Node 24.8.0, pnpm 11.2.2.
- Docker Engine 29.8.2 and Compose 5.5.1.
- Laravel 13.43.0, Next.js 16.4.6, React 19.3.0 (public frontend only).
- Tailwind CSS 4.3.3, Alpine.js 3.17.5, MariaDB 11.8.9.
- Exact PHP and JavaScript resolutions are in their respective lockfiles.

## Initialization commands

```sh
composer create-project laravel/laravel apps/backend '^13.0' --no-interaction --no-scripts
pnpm create next-app@latest apps/frontend --ts --tailwind --eslint --app --src-dir --import-alias '@/*' --use-pnpm --yes --disable-git
pnpm install
composer --working-dir=apps/backend update --lock --no-interaction
php apps/backend/artisan key:generate
docker compose --env-file .env -f infra/compose.yaml up -d --wait
```

The generated nested pnpm workspace/lockfile was replaced with one root workspace
and lockfile. Local environment files were prepared with randomly generated
passwords, which are not printed or included in examples.

## Checks performed

| Command/check | Result |
| --- | --- |
| `pnpm install --frozen-lockfile` | Passed; no lockfile changes required |
| `pnpm build` | Both independent application build scripts passed |
| `pnpm check` | ESLint and `next typegen && tsc --noEmit` passed |
| `pnpm test:backend` | 2 tests, 2 assertions passed |
| Backend `composer validate --strict` | Passed |
| Backend `vendor/bin/pint --test` | Passed |
| Backend `php artisan db:show --counts` | MariaDB connection succeeded; zero tables |
| Compose startup with `--wait` | MariaDB healthy |
| Git ignore checks using a temporary repository | Secrets, dependencies, and build output ignored; examples and lockfiles trackable |

Started Laravel with `php artisan serve --host=127.0.0.1 --port=8000`, Next.js with
`pnpm --filter @basecamp/frontend dev --hostname 127.0.0.1`, and Vite with
`pnpm dev:backend`. Local HTTP requests verified status 200 and expected content
for Laravel `/`, Laravel `/up`, Next.js `/`, and Vite `/resources/js/app.js`.
The temporary application servers were then stopped. MariaDB remains running;
use `pnpm db:down` to stop it while retaining the data volume.

The PHP tests are the scaffold's smoke tests. There are no business rules to test
yet. HTTP verification checks startup/content, not browser interaction of Alpine.

## Environment caveats and deferred work

- Restricted execution could not access Composer downloads or Docker's socket.
  Downloads and local service verification succeeded with approved elevated execution.
- pnpm reports `SecItemCopyMatching failed -50` in restricted execution. Approved
  elevated execution works; ordinary terminal execution requires macOS keychain access.
- The Next.js generator selects ESLint 9, which prints a deprecation warning.
  It remains compatible with the generated configuration and lint passed.
- No Git repository was initialized and no commits were made.
- Wildcard DNS/TLS/proxy setup, hostname resolution, authentication/Sanctum, API
  contracts, business modules, and migrations remain later-phase decisions.
