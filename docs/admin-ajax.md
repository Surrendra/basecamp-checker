# Administrative AJAX interactions

This Phase 3.5 enhancement adds progressive AJAX writes, reusable modal forms, toasts,
loading feedback and inline errors. Existing web URLs, Form Requests, Policies, access
scope services and transactional business writers remain authoritative. No migrations,
model/schema changes or Next.js source changes were introduced.

## Request and response contract

The existing user, role and assignment write routes accept `Accept: application/json`
with normal session cookies and CSRF protection. Success returns:

```json
{"success": true, "message": "Pengguna berhasil dibuat.", "data": {"id": 123}}
```

Create operations use HTTP 201; updates, deactivation and revocation use 200. Users are
deactivated, never destructively deleted. Roles continue to protect system names/status.
Traditional form requests still redirect with flash messages after the same service calls.
Role deletion/permission creation remain unavailable because these were not existing
business capabilities. The permission catalog is read-only.

Laravel validation responses keep HTTP 422 and the standard `message`/`errors` shape:

```json
{"message": "Periksa kolom yang ditandai.", "errors": {"name": ["Nama wajib diisi."]}}
```

Administrative JSON errors consistently handle 401, 403, 404, 419, 422, 429 and 500.
The exception boundary never serializes debug traces, SQL, exception classes or arbitrary
exception messages, even when APP_DEBUG is enabled. Normal exception reporting still
runs. Rate-limit headers are retained. Locale selection is applied in this boundary too,
because CSRF/rate-limit failures can precede the web locale middleware.

## Frontend modules

- `ajax.js`: same-origin fetch, CSRF/session headers, response parsing, status handling,
  method-spoofed form submission, pending-write guard, inline errors and submit state.
- `config.js`: reads a safely encoded, server-translated JSON configuration.
- `toast.js`: Alpine notifications with success/error/warning/info types, deduplication,
  manual dismissal and auto-dismiss for noncritical notices.
- `modal.js` / `modal-state.js`: delegated create/edit/confirmation triggers, loading,
  cancellation, native dialog focus/inert behavior, widget disposal and focus restoration.
- `datatable.js` / `table-state.js`: table setup, filters, reload and retained-page behavior.
- `select2.js`: bounded local/remote options, localized widgets, modal placement and cleanup.

jQuery is confined to Select2 integration; DataTables 3 uses its native constructor.
Alpine remains responsible for lightweight modal/drawer/notification/permission-picker state.

## Adopting the form pattern

```blade
<form method="POST" action="{{ route('admin.users.store') }}"
    data-admin-form data-refresh="users" data-reset-on-success>
    @csrf
    <!-- Existing validated fields -->
    <button class="button" data-submit-button>{{ __('common.save') }}</button>
</form>
```

Keep `@method('PUT')`, `@method('PATCH')` or `@method('DELETE')` for other verbs. Multipart
forms are physically posted with Laravel's method spoofing so PHP parses their values
reliably. `request()` also accepts explicit methods for other callers. No automatic write
retries are performed. Fields are captured before buttons are disabled; a WeakSet prevents
simultaneous submissions of the same form. Failure preserves input, and only success may
reset a form marked `data-reset-on-success`.

The helper renders validation using `textContent`, associates array errors with their
base select/input, marks native and Select2 controls invalid, and focuses an accessible
error summary. It handles unexpected HTML responses as failures without injecting them.
Persistent critical toasts explain expired sessions, denied access or server failures;
users can refresh/sign in normally without the helper silently retrying a write.

## Modal forms

Create/edit links retain their real `href` and add `data-modal-url`. The same authorized
GET route returns its form content when `X-Admin-Fragment: form` is supplied. A JSON Accept
header ensures unauthenticated/forbidden errors are JSON, while successful form fragments
remain HTML. `layouts/fragment.blade.php` renders only the existing content section.
The fragment is escaped Blade output, not a JSON dump of a model or credentials.

`data-modal-cancel` closes a dialog while keeping normal full-page cancel navigation.
Native dialogs trap focus and provide background inertness; Alpine controls visibility.
Loading requests are abortable, pending writes block accidental closure, and closing
cleans Select2/Alpine state and restores the original trigger (or main content after a
row refresh). Confirmation buttons carry an authorized route and a localized label;
confirmation forms use the same AJAX writer and server authorization.

On success, `admin-saved` carries the source form, safe response and comma-separated
`data-refresh` resource names. The modal closes and the relevant tables reload without
resetting their current page. If a last-page record disappears, the table moves to the
last available page. Classic full-page forms also submit with AJAX when JavaScript is
available. Logout and locale switching remain normal forms: replacing the session or
rendering the entire interface in another language intentionally uses navigation.

## Packages and styling

Backend dependencies: `datatables.net-dt` 3.1.5 (core is transitive), `select2` 4.1.1,
and `jquery` 3.7.1. These are the libraries explicitly permitted by the request. No
Yajra, Bootstrap, Livewire, React, Vue, Inertia or notification library was added.
The backend package manifest and pnpm lockfile record them. Tailwind 4 remains the
primary style layer; minimal widget overrides reuse Premium Nature tokens.

New translations live in matching `lang/id/ajax.php` and `lang/en/ajax.php`. PHP supplies
all user-visible JavaScript strings using JSON_HEX_* encoding. Existing locale session
selection, display-label helpers and validation translations remain in use.

## Verification and practical limits

Run the existing backend test commands plus:

```sh
pnpm --filter @basecamp/backend test:ui
```

Node tests exercise the actual shared utilities with small DOM/network doubles: HTTP
error handling, same-origin/CSRF headers, duplicate-submit blocking, failed-write input
retention, inline error text safety, pagination retention/correction, modal cancellation/
cleanup and toast deduplication. They are not browser or third-party widget end-to-end tests.
Laravel tests cover real application dispatch with isolated transaction-only MariaDB
fixtures: JSON writes/errors, CSRF/session handling, privilege escalation/IDOR rejection,
server-side counts/search/sort/paging and dropdown scopes/initial multiple selections.

The browser access host is unavailable; screenshots, actual Select2 keyboard behavior,
mobile/tablet layout and browser console checks remain unverified. No browser-test pass
is claimed. Native defaults are limited to 20 authorized options plus selected values;
remote search supplies larger datasets. JavaScript-disabled operation is therefore limited
for large option lists. A pending-form guard prevents concurrent clicks, but does not
provide distributed exactly-once execution after a lost network response. There is no
automatic write retry or new database idempotency schema.

The permission matrix compares up to 10 chosen roles at once instead of loading an
unbounded role/permission grid. Permission editing still loads the application's code-owned
permission catalog, an intentionally small fixed dataset. Further performance tuning of
row Policy checks can be considered if administrative datasets become very large.

Recommended Phase 4 remains scoped mountain/basecamp master-data workflows, followed by
reservation workflows. No Phase 4 business module was started.

## Final validation and changed-file summary

- Complete isolated MariaDB backend suite: **90 passed, 1,818 assertions**.
- Default database-free suite: **24 passed, 1,241 assertions**, 66 opt-in tests skipped.
- Frontend utility/regression suite: **9 passed**.
- Actual compiled-bundle DOM smoke check: passed for Select2 create/edit/reopen, widget
  initialization, dialog dropdown placement and cleanup. This is separate from browser QA.
- Workspace production build/static checks, Pint and Blade compilation: passed.
- Browser host unavailable: real-browser mobile, keyboard and console checks remain open.

New PHP boundaries: `AdminTables`, `AdminResponse`, `TableController`, `OptionController`,
`TableRequest`, and `OptionRequest`. Existing user/role/staff controllers gained JSON success
responses and bounded selection defaults. Active-user middleware gained a JSON 401 branch.
The exception bootstrap gained a sanitized JSON boundary. New reads are registered in
`routes/web.php`; existing business write routes are retained.

Presentation changes include the four listing pages, user/role form views, authorized action
partials, shared remote-table and interactive/modal/toast components, a fragment layout,
admin layout hooks, Tailwind widget styles and the new JavaScript modules listed above.
`lang/{id,en}/ajax.php` supplies messages, and the localization coverage test now includes
that group. Backend AJAX tests and `tests/Frontend/admin.test.mjs` cover the new contracts.
`apps/backend/package.json` adds the three permitted libraries and `test:ui`; pnpm's
workspace lockfile records the dependency installation. Next.js source, models, migrations,
database credentials, and business services/policies remain unchanged.

The installed Postman CLI does not support `postman status`. No Postman workspace was
created or published; contract documentation and Laravel request-dispatch tests were used
for this internal session-authenticated dashboard enhancement. No live/Postman endpoint
verification is claimed.

### Table action dropdowns

User, role and active-assignment row actions now share `x-admin.actions-dropdown`.
The localized Tindakan/Actions button opens a native auto popover in the top layer,
so table overflow does not clip its contents. Positioning aligns it to the button and
flips above when space below is insufficient. Outside clicks and Escape dismiss it;
ArrowDown opens it and focuses the first action. Scroll/resize dismiss stale positions.

Existing Policy/Gate conditions still determine whether each menu/action exists. Edit
links retain modal/full-page targets; deactivate/revoke still require confirmation.
Modal focus returns to the visible dropdown trigger rather than a hidden menu link.
No new package was added. Production build, Pint, Blade compilation, all 90 isolated
backend tests and all 10 frontend utility tests passed. Browser visual QA remains unverified.
