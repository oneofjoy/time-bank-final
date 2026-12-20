# Phase 8 verification and academic demo

Verification date: 3 December 2026. PHP 8.2.12, Laravel 12.75.0, Tailwind 4.3.5, and Vite 7.3.8. The local checkout did not have Git metadata, so the work was verified through runtime checks and file inspection.

| Check | Result |
| --- | --- |
| Complete Laravel suite on SQLite in memory | 93 passed, 1,526 assertions, zero failed or skipped. |
| Full academic demo | One feature test executes all six scenarios with synthetic accounts, including early completion and review-gated settlement. |
| Isolated MariaDB 10.4.32 | Seven migrations applied, six concurrent cases passed with 37 assertions. All 12 admin audit queries ran against MariaDB. |
| Development MariaDB 10.4.32 | Seven migrations already applied. Zero findings across all 12 integrity checks in a read-only run. No application data was changed for verification. |
| Formatting and production build | Pint passed on the changed PHP files, and the Tailwind and Vite build published 40 landing files and emitted six Vite files. |
| Production staging | Verified the allowlisted package with a temporary example origin. Composer production install and platform requirements passed, then configuration, route and Blade caches compiled. |
| Design baseline | The SHA-256 hash of `DESIGN.md` stayed identical. |

## Run local checks

```powershell
php artisan test
php artisan test --filter=AcademicDemoTest
php artisan route:list --path=admin
npm.cmd run build
node landing/js/build-local-components.mjs --check
```

The feature suite uses the forced SQLite configuration in `phpunit.xml` and never needs the XAMPP database. The MariaDB integration test in `tests/Integration/booking-concurrency.php` requires a separate loopback MariaDB instance on a non-default port, an empty migrated database named `timebank_phase6_<eight hex digits>`, and `APP_ENV=testing` with isolated DB environment variables. Run the integration script only after confirming its endpoint. The six races cover same-slot booking, overspending across distinct slots, cross-role overlap, duplicate settlement, duplicate refund and settlement against ineligible cancellation. Each case verified both workers were blocked by real row locks before release.

Development integrity ran checks for negative wallets, duplicate grants, settlements and refunds, conflicting outcomes, lifecycle mismatches, invalid outstanding reserves, missing settlements, wallet drift, incorrect transaction owners or amounts, and inconsistent learning session or material links. Database relationships, generated unique keys, and checks remain as documented in the [data dictionary](DATABASE.md). File findings are separate from ledger integrity. See [storage measurements](PERFORMANCE.md).

## Academic demonstration

The test submits real Laravel routes and controls the in-session clock to avoid waiting for scheduled times. It keeps account and storage fixtures isolated.

| Scenario | Verified result |
| --- | --- |
| 1. Register | Two members initialize profiles and wallets with one 60-minute starter transaction each and reach the workspace. |
| 2. Prepare to teach | Tutor updates their bio and avatar, publishes a covered offering, and adds two slots. Learner finds the offering through Explore. |
| 3. Learn and exchange credit | Learner reserves 30 minutes. Tutor ends the session after 12 minutes. Reserved and available balances hold until the learner submits a rating. Then 12 minutes reach the tutor, 18 minutes return to the learner, and both wallet histories show the matching movements. |
| 4. Materials | Tutor uploads and replaces an image attachment. Learner downloads both versions, an outsider is denied, tutor deletes the file, and a late upload after completion is forbidden. |
| 5. Cancellation | The second booking reserves 30 minutes and is cancelled before its start. The ledger records one refund. A repeat request fails. |
| 6. Administration | A provisioned administrator signs in, sees the statistics, adds a category, and reviews users, bookings, transactions, storage and credit integrity. Member access is forbidden. Separate tests cover category edit, delete and in-use protection. |

For a manual demonstration, provision a separate local database before running migrations and `php artisan db:seed --class=TimeBankDemoSeeder`. The existing seeder is repeatable. Use registration for interactive member accounts with known passwords, and use `timebank:create-admin` for a separately authorized demo administrator.

The revised demo asserts both wallet balances before review and after settlement. It also covers a missing or invalid rating and a repeated submission. Separate tests cover a session shorter than one minute, an overlong session, and a booking that falls on different UTC and WIB dates. The MariaDB race suite checks that simultaneous review submissions for a shortened session pay the tutor and return unused credits exactly once.

## Browser verification

Chrome via Playwright CLI used a dedicated local HTTP server and a temporary SQLite database. It verified the landing anchor navigation, login error feedback, registration, logout, role separation, and rejection of a mutation without a CSRF token. The landing, authentication forms and six admin pages rendered without page-level horizontal overflow at 320, 390, 768 and 1440 px. Four member routes were also checked at 390 px. The desktop sidebar collapsed and reopened, the mobile drawer supported Enter and Escape with focus restoration, and the account dropdown and category deletion dialog worked. Category creation, editing, deletion and the empty search state were checked in the browser. The tutor file form rejected a text file and accepted a valid PNG.

The browser run recorded no uncaught JavaScript errors or missing assets. Its one console error corresponded to the intentional 403 from a member attempting to open `/admin`. Load timings and request counts are in [performance and storage](PERFORMANCE.md).

## Route inventory

Laravel reports 65 route entries, including 40 under `/app`, 18 under `/admin`, and 7 others. The published static page and assets are web-server paths.

| Admin path | Methods | Behavior |
| --- | --- | --- |
| `/admin` | GET | Database totals and recent bookings |
| `/admin/users`, `/admin/users/{user}` | GET | Searchable users and read-only account activity |
| `/admin/categories` | GET, POST | Category list and creation |
| `/admin/categories/create`, `/admin/categories/{category}/edit` | GET | Category forms |
| `/admin/categories/{category}` | GET, PATCH, DELETE | Detail and safe category mutations |
| `/admin/offerings`, `/admin/offerings/{skill}` | GET | System-wide offering monitor |
| `/admin/offerings/{skill}/deactivate` | PATCH | Confirmed deactivation |
| `/admin/bookings`, `/admin/bookings/{booking}` | GET | Booking and session monitor |
| `/admin/credits`, `/admin/credits/integrity` | GET | Ledger and integrity audit |
| `/admin/storage` | GET | File and metadata usage audit |

## Main changed areas

- Administration: `routes/admin.php`, `app/Http/{Controllers,Requests}/Admin/`, `app/Services/Admin/`, `resources/views/admin/`, `resources/views/layouts/admin.blade.php`, `resources/views/components/admin/`, and the workspace navigation configuration, components and CSS.
- Security: `CreateAdministrator.php`, both auth controllers, `WebResponsePolicy.php`, `bootstrap/app.php`, `routes/web.php`, and `public/.htaccess`.
- Publishing and deployment: selected landing HTML sources, `scripts/publish-landing.mjs`, `scripts/package-production.mjs`, `package.json`, `.env.production.example`, and generated static output, robots, and sitemap.
- Verification: `AcademicDemoTest.php`, `AdminWorkspaceTest.php`, `LandingTest.php`, and `Auth/RegistrationTest.php`.
- Documentation: the README, roadmap, security audit, performance, SEO, testing, deployment, and requirement traceability.

## Phase 8 completion

- Administrator access, read-only monitoring, category CRUD and offering moderation passed verification.
- Application security, dependency, integrity and storage reviews were completed with recorded findings and limitations.
- Public SEO, the production build and a production-only stage were verified locally.
- Functional tests, all six demo scenarios, and responsive browser checks passed.
- The design baseline and database schema were preserved. No migrations were added or applied to the development database. Requirements are mapped in the [IS556 traceability matrix](REQUIREMENT_TRACEABILITY.md).

Phase 8 prepared the application for Phase 9 visual improvement. Production hostname, hosting capabilities, and deployment checks remain Phase 10 work.
