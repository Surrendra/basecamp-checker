# Administrative localization and Tailwind CSS

## Languages and configuration

The Laravel administrative interface supports Bahasa Indonesia (`id`) and English (`en`).
Indonesian is the default and fallback. There is no Accept-Language/browser negotiation.
The existing backend `.env` and `.env.example` locale entries are now:

```dotenv
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
```

Only those two local `.env` entries were changed. Database credentials and other settings
were preserved. Config defaults are also Indonesian. After changing locale configuration
on a deployed installation, clear/rebuild its configuration cache through the normal
release process. No database column, migration, schema, or model change was introduced.

## Translation files

Both `apps/backend/lang/id/` and `apps/backend/lang/en/` contain matching files and keys:

- `auth.php`: sign-in forms, credential errors, throttling, password visibility.
- `navigation.php`: implemented navigation, breadcrumbs, account and sidebar labels.
- `dashboard.php`: scoped count labels, welcome message, access overview.
- `users.php`: filters, forms, status/action descriptions, feedback and validation messages.
- `roles.php`: role management, permission selection and predefined system-role labels.
- `permissions.php`: catalog labels, module/action display names and seeded descriptions.
- `assignments.php`: staff directory, assignment actions, status and error messages.
- `common.php`: shared actions, confirmation, errors, accessible labels, language names.
- `pagination.php`: navigation and complete count/range messages.
- `passwords.php`: password broker feedback and enumeration-safe reset-request response.
- `validation.php`: Laravel validation messages and readable field attributes.

The native reset notification and framework error-page strings also use `id.json` and
`en.json`, because those framework templates use source-text translation keys. Indonesian
validation messages were adapted from [Laravel Lang](https://github.com/Laravel-Lang/lang/blob/main/locales/id/php.json);
the MIT notice is retained in `lang/Laravel-Lang-LICENSE.md`. No runtime language package
was installed.

Blade uses native `__()` calls. Complete sentences/count messages use named placeholders;
translation output is escaped normally. Alpine labels use Blade `@js()` serialization,
rather than inserting translated text directly into JavaScript string literals. The HTML
`lang` attribute and Carbon date labels follow the selected locale.

`App\Support\UiLabels` translates known system-role labels, module headings, and default
seeded permission descriptions for display. Authorization still uses the original role
slugs and permission keys. Names, emails, mountain/basecamp names, custom role labels,
and custom database descriptions remain as entered. They are user data, not application
translation keys. Technical permission keys remain visible and searchable unchanged.

## Request flow and language switcher

`SetLocale` is appended to Laravel 13's `web` middleware group in `bootstrap/app.php`.
It runs with the session available and before controller/Form Request validation and
view rendering. It reads `session('locale')`, accepts exactly `id` or `en`, and applies
`id` for absent/invalid values. Each request resets the application locale explicitly.

`POST /locale`, named `locale.update`, uses a Form Request, normal web CSRF protection,
and a 30-request/minute route throttle. It validates the locale and stores only the
validated selection in the session. Existing application routes/URLs are unchanged.
The endpoint also supports guests so authentication pages can be switched before login.
It never grants account permissions or alters RBAC.

The redirect uses the session's previous URL only when its scheme, host, and effective
port match configured `APP_URL`, with user-info URLs rejected. It does not trust a
submitted redirect field or an arbitrary Referer. Otherwise it returns to the dashboard
for an authenticated user or login for a guest. Configure APP_URL to the trusted admin
origin; requests from a different development hostname safely use the fallback route.

The topbar and authentication layout share a native labeled select and explicit submit
button. Both language self-names remain recognizable. The selector is keyboard accessible,
uses the current selection, and requires no JavaScript. Its width is bounded on small
screens and the account chevron is hidden there to leave space for controls. Existing
navigation, dropdown, and drawer behavior is retained.

Login regenerates the session as before. Logout, account-inactive rejection, and completed
password reset still invalidate authentication sessions and regenerate CSRF tokens; only
the non-sensitive, validated UI locale is restored in the new session. No authentication
claims or prior session data are preserved by that restoration. Clearing/expiring the
session without restoration returns the interface to Indonesian.

## Coverage and maintenance

Translated pages include the overview, user listing/create/edit, role listing/matrix/
create/edit, permission catalog, staff assignments, login, forgot-password and reset-password.
Shared controls, empty/error/confirmation/loading states, flash messages, authorization
error text emitted by the access service, and validation attributes are localized.
AccessManager changes wrap human-facing messages only; its conditions, transactions,
audit identifiers, and authorization decisions are unchanged. The same applies to
existing authentication and management controllers.

To add UI text:

1. Add the same semantic key to the matching group in both languages.
2. Use `__('group.key')` in PHP/Blade and named placeholders for dynamic values.
3. Use `@js(__('group.key'))` for Alpine expressions, and ordinary escaped output for HTML.
4. Keep submitted field values, role slugs, permission names, routes, and stored data unchanged.
5. Run the localization tests and render the affected view in both languages.

To add another language later, supply a complete matching catalog and notification JSON,
add it to `SetLocale::SUPPORTED` and the native select, then extend locale/coverage tests.
Do not change the Indonesian fallback or enable browser negotiation implicitly. Custom
editable data would need a separate explicitly designed translation feature.

## Tailwind CSS audit

Tailwind CSS **4.3.3** is installed and integrated using `@tailwindcss/vite` with Vite.
`resources/css/app.css` imports Tailwind and explicitly includes Blade/JS source paths.
Both layouts load the CSS/JS entrypoints through `@vite`. Version 4's CSS-first `@theme`
tokens define the existing Premium Nature palette and locally hosted Inter font.
No Tailwind CDN, Bootstrap, Bulma, Livewire, Vue, React backend UI, or second CSS framework
was introduced. No application dependency/lockfile or Next.js source change was needed.

Repeated UI styles remain Tailwind `@apply` components. Necessary custom rules are limited
to font loading, drawer/collapse geometry, x-cloak and reduced-motion behavior. Class
variants are literal in source, including validation/status states and responsive switcher
controls; localization does not construct dynamic Tailwind class names. The production
build emits the required source-scanned utilities and retained design tokens.

Affected Blade templates were formatted with transient Blade Formatter 1.44.6 (4 spaces,
120-column wrapping). CSS/JSON used transient Prettier 3.10.1 (2 spaces). These tools were
not added to application manifests. PHP and language arrays were checked with Laravel Pint.

## Verification and limits

The database-free suite covers default Indonesian, both switches, session persistence,
invalid/array/traversal-like locales, CSRF, POST-only behavior, safe redirect rejection,
selected-locale validation, catalog parity/static key coverage, display-label isolation,
and native password-reset notifications. Isolated MariaDB tests render every implemented
admin view in both languages and retain existing authentication/RBAC/management tests.
Tests use the existing explicitly named test database and rollback transactions; no
schema operations or development-database tests were run for this enhancement.

Commands from the repository root:

```sh
pnpm build
pnpm check
pnpm test:backend
```

From `apps/backend`:

```sh
vendor/bin/pint --test
php artisan view:cache
BASECAMP_RUN_AUTH_TESTS=1 BASECAMP_RUN_DB_TESTS=1 DB_CONNECTION=mariadb DB_DATABASE=basecamp_checker_phase3_test php artisan test
```

The browser access host remains unavailable. Real mobile/tablet/desktop interaction,
screenshots and console checks were not completed; server-rendered views and builds are
not a substitute for that browser pass. The backend root foundation welcome page and
operator-only bootstrap CLI remain outside the administrative UI translation scope.
No known hardcoded English interface messages remain in the implemented admin/auth views;
proper names, language self-names, technical identifiers, and custom entered data are
intentionally preserved.

## File inventory

New implementation files:

- `apps/backend/app/Http/Middleware/SetLocale.php`
- `apps/backend/app/Http/Requests/LocaleRequest.php`
- `apps/backend/app/Http/Controllers/LocaleController.php`
- `apps/backend/app/Support/UiLabels.php`
- `apps/backend/resources/views/components/admin/language-switcher.blade.php`
- `apps/backend/tests/Feature/Admin/LocalizationTest.php`
- `apps/backend/lang/{id,en}/*.php` (the eleven groups listed above in each language)
- `apps/backend/lang/{id,en}.json`
- `apps/backend/lang/Laravel-Lang-LICENSE.md`
- `docs/admin-localization.md`

Updated infrastructure and message call sites:

- Backend `.env` (locale entries only), `.env.example`, `config/app.php`, `bootstrap/app.php`, `routes/web.php`.
- `app/Http/Controllers/Auth/{SessionController,PasswordController}.php`.
- `app/Http/Controllers/Admin/{UserController,RoleController,StaffAssignmentController}.php`.
- `app/Http/Middleware/EnsureActiveAdministrator.php`.
- `app/Services/Administration/AccessManager.php` (translated messages only).
- `tests/Feature/Admin/AdministrativeAccessTest.php`.

Updated presentation:

- `resources/views/layouts/{admin,auth}.blade.php`.
- `resources/views/auth/{login,forgot-password,reset-password}.blade.php`.
- `resources/views/admin/dashboard.blade.php`.
- `resources/views/admin/{users,roles}/{index,form}.blade.php`.
- `resources/views/admin/{permissions,staff-assignments}/index.blade.php`.
- `resources/views/components/admin/{confirm,empty,feedback,input,pagination,sidebar,table}.blade.php`.
- `resources/css/app.css` (formatting; existing tokens/rules preserved).

Final results: `pnpm build`, `pnpm check`, backend production rebuild, Blade compilation,
and Pint passed. The default suite passed 24 tests with 1,239 assertions (47 opt-in
integration tests skipped). The complete isolated MariaDB suite passed all 71 tests
with 1,650 assertions. Production CSS was checked for the switcher’s mobile/desktop
utilities and the retained forest token. Both locale environment entries were verified
as `id` in `.env` and `.env.example` without exposing unrelated configuration.
