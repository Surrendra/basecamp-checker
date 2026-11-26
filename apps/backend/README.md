# Backend

Laravel administration and REST API foundation. Follow the [root setup guide](../../README.md).

- `composer install` installs PHP dependencies.
- `php artisan serve` starts Laravel after local environment setup.
- `pnpm dev` starts Vite; `pnpm build` builds Blade/Alpine/Tailwind assets.
- `composer test` and `vendor/bin/pint --test` run checks.

Phase 2 adds eight database migrations, 34 entity models and factories, and repeatable
seeders. No authentication UI or workflow services are included. Read the
[database verification guide](../../docs/database/verification.md) before migrations
or database tests; preserve the configured DBngin MariaDB credentials.
