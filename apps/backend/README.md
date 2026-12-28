# Backend

Laravel administration and REST API foundation. Follow the [root setup guide](../../README.md).

- `composer install` installs PHP dependencies.
- `pnpm serve:backend` from the repository root starts Laravel with the project upload limits (10 MB per file, 32 MB per request, 256 MB processing memory), preserving existing PHP extensions. The launcher uses `--no-reload` to preserve PHP configuration in the child server. Restart it after changing upload limits or `.env`. External PHP-FPM/web servers must configure matching limits.
- `pnpm dev` starts Vite; `pnpm build` builds Blade/Alpine/Tailwind assets.
- `composer test` and `vendor/bin/pint --test` run checks.

Phase 2 adds eight database migrations, 34 entity models and factories, and repeatable
seeders. No authentication UI or workflow services are included. Read the
[database verification guide](../../docs/database/verification.md) before migrations
or database tests; preserve the configured DBngin MariaDB credentials.
