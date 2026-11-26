# Backend instructions

Follow the repository root AGENTS.md. Use Laravel, Blade, Alpine.js, and Tailwind only.
Use pnpm for frontend assets; Composer for PHP. Do not install starter kits or optional agent tooling.
Run `composer test` and `vendor/bin/pint --test` for PHP changes.
No migrations or authentication implementation belong to Phase 1.

Phase 2 adds schema/models/factories/seeders only; no controllers or workflow services.
Keep the configured MariaDB connection unchanged. Integration tests require explicit
`BASECAMP_RUN_DB_TESTS=1` and an already migrated development database; never reset schemas.
Read `../../docs/database/business-rules.md` before adding any operational writer.
