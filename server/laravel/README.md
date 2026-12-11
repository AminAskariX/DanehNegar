# Laravel application foundation

An independent Laravel 13 application under development, isolated from the working local prototype at repository root.

Requirements: 64-bit PHP 8.4, Composer 2, PDO SQLite. From this directory:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve --host=127.0.0.1
```

On Windows use PowerShell Copy-Item and New-Item instead of cp/touch if needed. Run `php tests/smoke.php` after migration. The existing migration wraps the SQLite reference schema; it deliberately rejects other database drivers. Composer lockfile has not yet been committed; CI will resolve dependencies before smoke testing.

**Not a production installation.** Only a Persian welcome page, framework health endpoint and SQLite migration are exposed. There are no inventory HTTP endpoints, no login, no Vue/Inertia integration, no MySQL migration or installer. Public document root must be this application's public directory, never the project or server directory. Do not expose the root prototype's Python server publicly.
