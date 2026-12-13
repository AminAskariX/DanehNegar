> Community edition: localhost and non-commercial use only. [License](../../LICENSE) · [Commercial edition](../../docs/COMMERCIAL-EDITION.md).

# DanehNegar server

See [main README](../../README.md) / [English README](../../README.en.md) for the module inventory. This is the Laravel 13 application; the root browser prototype is independent.

## Local development

PHP 8.4 (64-bit), Composer 2, Node.js 22, npm and PDO SQLite are required. Run from this directory:

```bash
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan dn:provision owner@example.com "Workspace owner"
php artisan serve --host=127.0.0.1
```

Owner provisioning prompts for a private password. Visit /login, then /dashboard or /workspace. The owner manages branches and existing memberships from the management screen. Staff creation is currently a trusted CLI operation:

```bash
php artisan dn:staff ORGANIZATION_ID BRANCH_ID staff@example.com "Staff name" barista
```

The authenticated API uses same-origin sessions, CSRF and server-derived actor identity. See [HTTP API](../../docs/HTTP-API.md). All server coffee quantities are integer milligrams and money integer rials. Pending operation retries use the original ID within the page; durable recovery across reloads is not yet implemented.

Run npm run typecheck, npm test, npm run build and php tests/smoke.php. CI fixtures require disposable databases. MySQL and MariaDB are experimental opt-in; see [database guide](../../docs/MYSQL-DEPLOYMENT.md). For no-SSH hosting use the [cPanel preview guide](../../docs/CPANEL-PREVIEW.md), not artisan serve. No production guarantee, password recovery, MFA, self-service invitations or live automatic upgrade yet. Never expose the private app or .env.

