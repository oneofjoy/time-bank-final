# Shared hosting deployment preparation

Phase 8 packaged the application and checked local compatibility. Production deployment and account access are scheduled for Phase 10.

## Build and stage

Use a fresh build checkout with PHP, Composer, and npm. Set the confirmed HTTPS origin first. Commands are shown for Windows PowerShell.

```powershell
npm.cmd ci
npm.cmd --prefix landing ci
$env:TIMEBANK_SITE_ORIGIN = Read-Host 'Confirmed HTTPS origin'
npm.cmd run build
npm.cmd run package:production -- ..\timebank-production
composer install --working-dir ..\timebank-production --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --working-dir ..\timebank-production --no-dev
```

Choose a new directory name for each staging run. The allowlist includes Blade views, runtime PHP, migrations, category seeders, built Vite output and the published landing. It excludes dependency and asset development trees, demo fixtures, tests, local credentials and SQL files, local logs and backups. Composer installs the 74 production packages from the lock. The staging tree measured 26,834,801 bytes after that installation. Keep `.env`, private user files, and real backups outside any published directory. CI or a build machine may prepare Composer dependencies when the account permits upload and its PHP/platform checks pass.

## Account compatibility checklist

| Requirement | Phase 8 evidence | Phase 10 check |
| --- | --- | --- |
| PHP and extensions | PHP 8.2.12 passed `composer check-platform-reqs --no-dev`. | Check PHP SAPI and CLI versions, required Composer extensions, PDO MySQL, JSON, ZIP, DOM, ctype, Fileinfo and mbstring. Check both platform requirements and application upload extensions. |
| MariaDB / MySQL | MariaDB 10.4.32 ran migrations, checks, stored generated columns, foreign keys and actual concurrent locking tests. | Confirm provider version and test migrations and representative transactions against its engine before release. |
| Host shell and Artisan | Composer install, package discovery, config caching, route caching and Blade caching passed on Windows. | Confirm cPanel SSH access, CLI PHP, Composer and allowed execution on the purchased account. [Rumahweb SSH documentation](https://www.rumahweb.com/journal/cara-menggunakan-ssh-di-hosting/) |
| Document root | The Laravel runtime includes only `public/` site assets. | Point the domain at `timebank/public/` and verify Apache rewrite and access rules. |
| HTTPS and cookies | Secure production configuration template prepared. | Validate certificate, redirects, reverse proxy scheme where applicable, and actual Secure/HttpOnly/SameSite cookies. |
| Files | Private authenticated download routes and a 10 MiB application limit. | Set `upload_max_filesize` to at least 10M, `post_max_size` to at least 12M, and verify Apache/proxy limits, temp space and writable private storage. |
| Job infrastructure | File sessions and cache and synchronous processing. | Confirm writable directories and capacity. No continuously running workers are required. |
| Host allowance | Local package and media measured. | Check disk, CPU, RAM, inode, process and concurrent-request limits. |

## Document root and startup

Use Laravel's recommended public document root where possible. When the provider requires `public_html`, store the application in a sibling directory, for example `~/timebank`, and publish the **contents** of its `public/` directory under `~/public_html`. In that deployed copy of `public_html/index.php`, set the maintenance-file, Composer autoloader and bootstrap paths to `__DIR__.'/../timebank/storage/framework/maintenance.php'`, `__DIR__.'/../timebank/vendor/autoload.php'`, and `__DIR__.'/../timebank/bootstrap/app.php'`. If the deployment separates these directories, bind Laravel's public path to the served directory for both the web entry point and Artisan, or retain identical Vite manifests and generated files at Laravel's default application public path. Verify assets via HTTP after deployment. Keep `.htaccess` with the front controller.

For a new deployment, populate `.env` from `.env.production.example`, configure APP_URL and scoped database credentials, and generate the application key once in a trusted terminal. Preserve the existing key on updates. Restrict writes to `storage/` and `bootstrap/cache/`. Learning materials, avatars and covers belong in the private local disk and are served by authorized Laravel routes, so TimeBank features do not depend on a public storage symlink.

Under an approved deployment change, apply migrations against the confirmed target, seed categories with `php artisan db:seed --force` for a new database if needed, and run `php artisan optimize`. Run `php artisan timebank:create-admin <username> <email>` interactively to provision a new administrator if authorized. Use production-specific credentials. Verify landing and assets, health, auth and authorization, one controlled booking and file transfer, robots and sitemap. Prepare backups of database, private storage and deployment configuration before any release. [Laravel 12 deployment documentation](https://laravel.com/docs/12.x/deployment)
