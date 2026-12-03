# Authentication and authorization

## Routes

| Method | Path | Name | Access |
| --- | --- | --- | --- |
| GET | / | home | Public static landing redirect |
| GET | /login | login | Guests |
| POST | /login | login.store | Guests |
| GET | /register | register | Guests |
| POST | /register | register.store | Guests |
| GET | /app | workspace | Signed-in users |
| POST | /logout | logout | Signed-in users |

The static landing links to Laravel. The Blade forms retain the existing panel, typography, shader, and responsive field styling. The landing CSS build provides the shared visual styles. Vite builds the form JavaScript, which handles password visibility, focus feedback, and submit state. Form submission and validation work without JavaScript. The public bundle excludes the old form previews and their demo script.

## Registration

The server validates the name, username, email, and matching password confirmation. It normalizes the username and email before checking uniqueness. The username allows 3–30 letters, numbers, or underscores. The password needs at least 12 characters and at most 72 bytes for bcrypt.

One transaction creates the member, profile, wallet, and starter ledger entry. The user model hashes the password, and the member role is assigned by the model default. The initial available balance comes from `TIMEBANK_STARTER_CREDIT_MINUTES`, which defaults to 60. The user, wallet, and grant uniqueness constraints also protect concurrent requests. The session starts only after the transaction commits. A database failure rolls back all four records and returns a form error.

## Login, sessions, and access

- Login accepts email or username. A failed credential check uses the same message for all accounts. Five failures within a minute for a normalized identifier and IP trigger a temporary limit. A second limit allows 30 login submissions per IP per minute.
- Registration and successful login rotate the session ID. Login can resume a same-origin intended page. Logout requires an authenticated POST, invalidates the session, and rotates the CSRF token.
- The Laravel web middleware enforces CSRF protection. Authentication errors only flash the identifier or the registration name, username, and email. The password fields are never populated by the application.
- The `access-admin` gate checks the account role on the server. Future admin routes can combine `auth` and `can:access-admin`. Administration resources and resource-level authorization are planned for later phases.
- The workspace entry shows the signed-in name, available Time Credits, and a sign-out button. Remember Me, password reset, email verification, and MFA are outside the Phase 3 MVP.

## Environment

Local development keeps the existing file session and cache configuration. For deployment, use HTTPS, set `APP_URL` to the HTTPS origin, set `SESSION_SECURE_COOKIE=true` and `APP_DEBUG=false`, and retain HttpOnly and SameSite=Lax. Keep the application key, database secrets, session records, and authentication cache private.

## Implementation record

| Area | Files |
| --- | --- |
| Controllers and validation | `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `app/Http/Controllers/Auth/RegisteredUserController.php`, `app/Http/Requests/Auth/LoginRequest.php`, and `app/Http/Requests/Auth/RegisterRequest.php` |
| Routing, middleware, and gate | `routes/web.php`, `bootstrap/app.php`, and `app/Providers/AppServiceProvider.php`. The routes use Laravel's existing middleware. |
| Views and assets | `resources/views/layouts/auth.blade.php`, `resources/views/components/auth-field.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/auth/register.blade.php`, `resources/views/workspace/index.blade.php`, `resources/js/auth.js`, `vite.config.js`, and `landing/Pages/Auth/auth.css` |
| Landing publication | Updated the navbar, CTA, and FAQ links or copy and the publication list in `scripts/publish-landing.mjs`. |
| Tests | Added `tests/Feature/Auth/AuthenticationTest.php` and `tests/Feature/Auth/RegistrationTest.php`. Updated `tests/Feature/LandingTest.php` to keep checking future routes. |

## Verification and completion

- [x] The authentication forms, password controls, and workspace entry work through Laravel's web routes.
- [x] The isolated PHPUnit suite passed 34 tests with 391 assertions on SQLite 3.39.2. This includes the Phase 1 landing and Phase 2 database tests. A forced starter ledger write failure verified that related accounts, profiles, and wallets roll back.
- [x] A transaction-scoped probe exercised registration, both login identifiers, session access, and logout against the XAMPP MariaDB 10.4.32 development database. The probe verified the password hash, default member role, related records, and starter entry. Rolling back the probe left domain row counts unchanged.
- [x] Chrome at 390px and 1440px verified the landing, responsive forms, CSRF rejection, error feedback, preserved non-sensitive values, password toggles, loading states, intended redirect, and sign-out. Browser submissions used a temporary SQLite database.
- [x] `npm.cmd run build` republished 40 matching runtime files after removing the three old preview files. Vite development and production assets loaded, and the `DESIGN.md` checksum is unchanged.

The design-taste layout checker found no horizontal overflow on either form at 390, 768, 820, 1024, and 1440px. Its only finding was the kit-specific `.wrap` selector. TimeBank uses `.site-container` and `.auth-content` for these layouts. PHP Pint passed.

Phase 4 can use the existing `workspace` route and authenticated session as the starting point for shared workspace navigation. This working directory has no Git metadata.
