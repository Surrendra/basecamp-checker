# Administrative authentication

Phase 3 uses Laravel's `web` session guard, Eloquent user provider, password broker,
and built-in password reset notifications. No starter kit or authentication package
was added. Public Next.js hiker authentication remains deferred.

## Flow and routes

| Method | Route | Name | Protection |
| --- | --- | --- | --- |
| GET / POST | `/login` | `login` / `login.store` | Guest; POST IP and email/IP limits |
| POST | `/logout` | `logout` | Authenticated; CSRF |
| GET / POST | `/forgot-password` | `password.request` / `password.email` | POST throttled; generic response |
| GET | `/reset-password/{token}` | `password.reset` | Broker token checked when submitted |
| POST | `/reset-password` | `password.update` | Throttled; CSRF; Form Request |

Login accepts email/password only, requires an active user, regenerates the session
ID and CSRF token, and redirects to `/dashboard`. Five failed attempts per normalized
email/IP are allowed per minute; an additional IP route limit applies. No remember-me
session is issued. Existing sessions are denied when the account becomes inactive.
Dashboard admission separately requires an active administrative role with
`dashboard.view`, or the explicit active super-admin exception. Hiker-only accounts
cannot enter, including when manually granted dashboard permissions or assignments.

Reset requests respond identically for absent, inactive, throttled broker requests,
and eligible users. Laravel stores a hashed, single-use, 60-minute reset token and
sends a notification to eligible active accounts. Reset passwords require confirmation
and at least 12 characters. Invalid/expired tokens get a generic failure. Success
rotates remember tokens, removes database sessions, invalidates the current session,
and returns to login. `auth.session` checks the password hash on protected requests,
including file-backed sessions. The login handler initializes that hash immediately
so a password reset before the first dashboard visit also invalidates the session.

## Deployment

Keep the existing `.env` and APP_KEY private. Set APP_URL to the trusted HTTPS admin
origin: reset URLs are built from this configuration, never from the request Host.
Use a real mail transport in production; the existing log mailer is for development
and does not deliver email. Treat development mail logs as sensitive because reset
notifications contain bearer links. Tests fake notifications and verify broker behavior;
actual SMTP delivery depends on deployment configuration.

Session cookies default to HttpOnly, SameSite=Lax, host-only scope, and Secure in
production. Session encryption defaults to true; existing explicit `.env` values
continue to take precedence. Keep SESSION_DOMAIN host-only rather than sharing the
administrative cookie with public basecamp subdomains. Set SESSION_SECURE_COOKIE=true
when serving HTTPS. Ensure production cache storage is shared between web processes
so login rate limits are consistent. Use HTTPS and disable APP_DEBUG in production.

## First super administrator

From `apps/backend`, after reviewing/applying migrations:

```sh
php artisan db:seed --class=AuthorizationSeeder --force
php artisan admin:create-super
```

The command prompts interactively for name, email, and hidden password/confirmation.
It creates a new account only, refuses to run noninteractively, and refuses when an
active super administrator already exists. It requires the seeded active system role,
locks access changes in a transaction, and records bootstrap and role-assignment audit
events. There are no default credentials. Additional administrators are created through
the dashboard. No development super administrator was created automatically.
