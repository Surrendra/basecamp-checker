# Administrative dashboard — Phase 3

Laravel serves Blade, Tailwind, and the existing Alpine.js dependency. The public
Next.js application is unchanged. No new dependencies, Livewire, React/Vue backend
components, future operational CRUD, or Phase 4 workflows were introduced.

## Routes and authorization

| Routes | Gates / Policies |
| --- | --- |
| GET `/dashboard` | dashboard.view; scoped counts |
| GET `/admin/users` | users.view; scoped pagination/search/status/role/sort |
| GET `/admin/users/create`, POST `/admin/users` | users.create; delegation service |
| GET `/admin/users/{user}/edit`, PUT `/admin/users/{user}` | UserPolicy update |
| DELETE `/admin/users/{user}` | UserPolicy delete; deactivation only |
| GET `/admin/roles` | roles.view; explicit permission matrix |
| GET `/admin/roles/create`, POST `/admin/roles` | RolePolicy create |
| GET `/admin/roles/{role}/edit`, PUT `/admin/roles/{role}` | RolePolicy update |
| GET `/admin/permissions` | permissions.view; read-only grouped catalog |
| GET `/admin/staff-assignments` | basecamp_staff.view; scoped active/revoked records |
| POST `/admin/staff-assignments` | basecamp_staff.assign; target and resource checks |
| DELETE `/admin/staff-assignments/{type}/{assignment}` | basecamp_staff.revoke; target and resource checks |

All protected routes use web/session CSRF middleware, auth, auth.session, and
EnsureActiveAdministrator. Policies/Gates are enforced on the server. Form Requests
validate authentication, password reset, user writes/list filters, role writes, and
assignment creation. Critical writes use the AccessManager transaction boundary and
write their audit records atomically. Route names use `admin.*` for management modules.

The responsive layout provides an Alpine mobile sidebar, top navigation/profile
menu/logout, breadcrumbs, flash/error feedback, confirmation dialogs, reusable inputs,
tables, empty states, pagination, and saving states. Sidebar links are permission-filtered
and enabled only for implemented modules. Dashboard data includes current user/active
roles, accessible mountain/basecamp counts, and scope information. Counts use scoped
queries; no reservation analytics are computed.

User forms support role/scope changes, active state, and an optional replacement password.
The service validates role-compatible scope regardless of UI selections. Mountain admins
must have a mountain; basecamp admins/staff must have a basecamp when saved through the
user form. Dedicated revocation may remove the final assignment to suspend resource
access without deactivating the user. Scoped assignment history remains visible after
revocation when the target's full assignment history stays inside the manager's scope.

## Validation and limits

See phase-3-report.md for file inventory and exact checks. Mail transport, trusted
production origin, secure cookies, and shared rate-limit storage remain deployment
configuration. No initial admin credentials are seeded; follow authentication.md for
the interactive bootstrap command. Audit events preserve assignment transitions;
assignment rows show the latest state. Custom roles require a system scope role for
resource access. The global role editor is intentionally restricted to super admins.
Large role matrices and assignment-form option lists are currently unpaginated;
resource/user tables themselves are server-paginated. Access writes serialize using
role-row locks, appropriate for this administrative foundation; revisit contention if
management-write volume grows. Browser accessibility/focus refinements can be extended
in a later UI pass without changing authorization rules.

Recommended next phase: scoped mountain/basecamp master-data workflows, then reservation
workflows with their own Policies, Form Requests, transaction services, and tests.
Phase 4 has not been started.


## Phase 3.5 — Premium Nature refinement

Phase 3.5 changes presentation only: Blade templates/components, CSS, extracted Alpine
interactions, local font assets, and resource indentation settings. Controllers, services,
authentication/authorization logic, models, routes, migrations, database schema, and
Next.js source remain unchanged. The previous Phase 3 route and security contracts
continue to apply.

### Design system

CSS `@theme` tokens define forest #234B3C (hover #183B2E), canvas #F5F7F2,
sidebar #F8FAF7, surface #FFFFFF, gold #C5A46D, sage #64766A, ink #1F2D26,
muted #718077, border #E4EAE3, success #16835D, warning #D39A36, danger #C84C4C,
and info #3779A5. Task-critical secondary text uses sage for stronger contrast;
gold is used sparingly for visual emphasis. Inter is self-hosted as one variable WOFF2
font with its SIL Open Font License, so no runtime font requests leave the application.
Body text is 14px, page titles 24–28px, section titles 18px, with tabular statistics.
Cards use subtle borders, 12–16px radii, and consistent 20–24px internal spacing.

### Pages and reusable components

Redesigned: overview, user list/create/edit, role list/matrix/create/edit, permission
catalog, and staff assignments. Login, forgot-password, and reset-password presentation
also use the shared tokens and controls; their routes and submissions are unchanged.

New components: sidebar, nav-item, icon, page-header, badge, select, field-error, and
pagination. Improved components: input (including password visibility), feedback,
empty state, table, and confirmation dialog. An inline outline SVG icon component
avoids an icon package. Native details disclosures keep row actions in table flow;
native dialog modals use the browser top layer to avoid table clipping.

Role editing supports permission search, module select/clear, clearing all selections,
and a selected count. Hidden-by-search permissions stay selected and remain part of
normal form submissions. Protected roles are identified and their name/status controls
reflect existing backend constraints. The catalog and matrix have local search.
Staff assignment displays roles and basecamp parent mountains, preserves existing
assignment selectors/actions, and adds user search plus current-page directory filtering.
No unsupported last-login field, charts, notifications, or placeholder modules were added.

### Responsive and accessible behavior

The desktop sidebar is 272px expanded and 80px collapsed, with localStorage persistence,
icon labels and native title tooltips. Below 1024px it becomes a closed-by-default drawer
with backdrop/Escape dismissal, close-on-navigation, background scroll locking, inert
background content, and focus containment/restoration. Viewport changes update Alpine
state so inert behavior follows the breakpoint. Content uses a bounded responsive grid,
with table overflow contained in keyboard-focusable regions. Stats stack on narrow screens.

Semantic headings, labels, required indicators, field-level error associations, a skip
link, visible focus outlines, explicit status text, and reduced-motion styles improve
accessibility. Native dialogs supply modal focus trapping and background inertness;
Cancel receives initial focus and closing restores the trigger. Password visibility and
account disclosure buttons expose their expanded/pressed state. Forms retain normal
HTML submissions and show busy/disabled states during submission.

### Validation and remaining UI limits

- Existing complete MariaDB test suite: 57 passed, 814 assertions, on the isolated test
  database using transaction rollback. This covers authentication, RBAC, user/role form
  writes and staff assignment actions without changing their contracts.
- Default `pnpm test:backend`: 13 passed, 44 intentionally skipped integration tests,
  504 assertions; no default database connection.
- `pnpm build`, `pnpm check`, final `pnpm build:backend`, and Pint: passed.
- PHP/Blade view compilation and JavaScript syntax checks: passed.
- Dependency-free Alpine state checks: passed for collapse persistence, drawer
  open/close/resize and scroll behavior, permission search/select/clear.
- Representative HTML previews were rendered from fictional fixtures inside a rolled-back
  test transaction, including long-name and revoked-assignment records.

**Visual verification remains incomplete:** the browser access host was unavailable and
native Chrome access timed out. No mobile/tablet/desktop screenshot inspection or browser
console check was completed. The intended 320/768/1024/1440px layouts, native select search
behavior, modal focus, dropdowns, and interactive error/empty states still need a real
browser pass. Do not interpret template rendering or state checks as visual/browser QA.
Local directory filters apply only to the currently paginated records, and this is stated
in the interface. Font loading uses swap; system sans-serif is the fallback.

Recommended Phase 4 remains scoped mountain/basecamp master-data workflows followed by
reservation workflows. No Phase 4 functionality is included in the UI redesign.

### Phase 3.5 file inventory

- `apps/backend/.editorconfig`
- `apps/backend/resources/css/app.css`
- `apps/backend/resources/fonts/Inter-LICENSE.txt`
- `apps/backend/resources/fonts/inter-variable.woff2`
- `apps/backend/resources/js/admin/interactions.js`
- `apps/backend/resources/js/app.js`
- `apps/backend/resources/views/admin/dashboard.blade.php`
- `apps/backend/resources/views/admin/permissions/index.blade.php`
- `apps/backend/resources/views/admin/roles/form.blade.php`
- `apps/backend/resources/views/admin/roles/index.blade.php`
- `apps/backend/resources/views/admin/staff-assignments/index.blade.php`
- `apps/backend/resources/views/admin/users/form.blade.php`
- `apps/backend/resources/views/admin/users/index.blade.php`
- `apps/backend/resources/views/auth/forgot-password.blade.php`
- `apps/backend/resources/views/auth/login.blade.php`
- `apps/backend/resources/views/auth/reset-password.blade.php`
- `apps/backend/resources/views/components/admin/badge.blade.php`
- `apps/backend/resources/views/components/admin/confirm.blade.php`
- `apps/backend/resources/views/components/admin/empty.blade.php`
- `apps/backend/resources/views/components/admin/feedback.blade.php`
- `apps/backend/resources/views/components/admin/field-error.blade.php`
- `apps/backend/resources/views/components/admin/icon.blade.php`
- `apps/backend/resources/views/components/admin/input.blade.php`
- `apps/backend/resources/views/components/admin/nav-item.blade.php`
- `apps/backend/resources/views/components/admin/page-header.blade.php`
- `apps/backend/resources/views/components/admin/pagination.blade.php`
- `apps/backend/resources/views/components/admin/select.blade.php`
- `apps/backend/resources/views/components/admin/sidebar.blade.php`
- `apps/backend/resources/views/components/admin/table.blade.php`
- `apps/backend/resources/views/layouts/admin.blade.php`
- `apps/backend/resources/views/layouts/auth.blade.php`
- `docs/admin-dashboard.md`

- `docs/admin-dashboard.md` (this design, validation, and inventory update)
