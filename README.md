# TimeBank

TimeBank is a community skill exchange. The public site is static HTML, CSS, and vanilla JavaScript. Laravel serves authentication and the Blade member and administrator workspaces.

## Local setup on Windows

Use PHP 8.2 or later with the [Laravel 12 PHP extensions](https://laravel.com/docs/12.x/deployment#server-requirements), Composer 2, and Node.js 20.19+ or 22.12+ with npm. Enable `pdo_mysql` for database access. Run these commands from the project root on a fresh checkout:

```powershell
composer install
if (-not (Test-Path -LiteralPath .env)) {
    Copy-Item -LiteralPath .env.example -Destination .env
    php artisan key:generate
}
npm.cmd ci
npm.cmd --prefix landing ci
npm.cmd run build
php artisan serve
```

Visit `http://127.0.0.1:8000`. Laravel redirects `/` to the static landing page. Use `/register` to create a member account, or `/login` to sign in with an email address or username. Members enter `/app`, and administrators enter `/admin`. See the [authentication routes and security settings](docs/AUTHENTICATION.md).

Run `npm.cmd run dev` in a second terminal when working on workspace assets. To build just the Laravel assets, run `npm.cmd exec -- vite build`. The workspace guide lists the member routes, Blade components, and features available in Phase 4. [Workspace guide](docs/WORKSPACE.md)

Phase 5 adds editable profiles and avatars, account settings, skill offerings, teaching slots, and Explore Skills. Profile pictures and covers use Laravel's private local disk and authenticated image routes. [Member features and routes](docs/MEMBER_FEATURES.md)

Phase 6 connects Explore Skills to booking, sessions, refunds, and Time Credit settlement. Use My Learning, My Teaching, My Schedule, and Time Wallet to follow the booking. [Booking and credit workflow](docs/BOOKING_AND_CREDITS.md)

Phase 7 adds tutor-managed files and participant downloads in Session Details. Enable PHP ZIP, DOM, and Fileinfo and allow multipart requests above the 10 MiB file limit. [Learning materials and PHP configuration](docs/LEARNING_MATERIALS.md)

Phase 8 adds administrator monitoring and category management, read-only integrity and storage audits, public SEO and production packaging. See the [security audit and authorization matrix](docs/SECURITY_AUDIT.md), [testing and demo evidence](docs/TESTING.md), and [deployment preparation](docs/DEPLOYMENT.md).

To provision a new administrator on a database you are authorized to modify, use the interactive command below and set a unique password when prompted.

```powershell
php artisan timebank:create-admin <username> <email>
```

## Working on the landing page

Edit `landing/index.html`, the sections in `landing/Pages/Home/Sections/`, or the shared modules in `landing/Shared/`. Paths to the static frontend in `DESIGN.md` are relative to `landing/`.

```powershell
npm.cmd run build:landing
node landing/js/build-local-components.mjs --check
```

The landing uses its own Tailwind CLI installation and lockfile. The root build runs that pipeline, composes the published HTML from its source sections, copies runtime files into `public/landing/`, and builds the separate workspace and authentication assets with Vite. `landing/index.html` works as a direct preview of the static sections. Open the integrated site through Laravel when using the account links. Use `public/` as the Laravel document root. Treat `public/landing/`, `public/build/`, `public/robots.txt`, and `public/sitemap.xml` as generated output. [SEO configuration](docs/SEO.md)

## Database settings

The landing page and health check can run before the database is provisioned. Laravel uses file-backed sessions and cache and a synchronous queue during setup.

Start MySQL in the XAMPP Control Panel. The verified development setup uses MariaDB 10.4.32. On a new machine, use an authorized local database administrator to provision `timebank` with `utf8mb4` and `utf8mb4_unicode_ci` and a dedicated account with access to that database. Use the existing account when it is already provisioned. Keep the actual password in the local `.env`, which is ignored by Git.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=timebank
DB_USERNAME=timebank
DB_PASSWORD=
```

Set `DB_PASSWORD` in `.env` to the authorized account's password. Keep `.env.example` as a placeholder. With the server and credentials ready, verify the connection and inspect the migration status:

```powershell
php artisan config:clear
php artisan db:show --database=mysql
php artisan migrate:status
```

Once the connection and schema are confirmed, apply pending migrations and verify their status. Then seed the skill categories:

```powershell
php artisan migrate
php artisan migrate:status
php artisan db:seed
```

The category seed includes **Other** for skills that do not fit a named category.

To populate a local demo database with the two sample members and four booking scenarios, run:

```powershell
php artisan db:seed --class=TimeBankDemoSeeder
```

The demo seeder is available in local and testing environments. A repeat run preserves existing demo balances and booking history. Use `TIMEBANK_STARTER_CREDIT_MINUTES` to configure the initial grant. The default is 60 minutes, and the sample scenarios require at least 30 minutes to fund their bookings.

For the Overview skyline, set `TIMEBANK_ACTIVITY_DEMO_PASSWORD` in the current shell before the first run and run `php artisan db:seed --class=LearningActivityDemoSeeder`. Sign in locally as `skyline_demo` with that password. The dataset adds 42 completed lessons across 18 dates for that demo member. A repeat run preserves the password and the seeded history.

See [the ERD and data dictionary](docs/DATABASE.md) and the [Phase 2 plan](docs/phase-2-plan.md).

## Verification

`phpunit.xml` configures the test connection as SQLite `:memory:`. Keep the XAMPP development connection separate from tests that use `RefreshDatabase`.

```powershell
composer validate --no-check-publish
composer check-platform-reqs
php artisan route:list
php artisan test
npm.cmd run build
```

## Version control

Keep the application source, migrations, seeders, tests, documentation, lockfiles, and the two environment templates in Git. The root build regenerates the published landing, Vite output, robots file, and sitemap after checkout. The generated CSS and fragment bundle under `landing/` stay in Git so the direct-file preview works without a build.

Local credentials, installed dependencies, uploads, logs, database exports, and browser output stay in the working copy. Review the file list with `git add --dry-run --all` before staging a new repository.
