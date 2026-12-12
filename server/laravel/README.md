# Laravel application foundation

Development server separated from the browser prototype in the repository root.

Requirements: 64-bit PHP 8.4, Composer 2, PDO SQLite. From this directory:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan dn:provision owner@example.com "Workspace owner"
php artisan serve --host=127.0.0.1
```

The provisioning command prompts for a password privately, creates a new account and its own organization with a main branch in one transaction. It refuses to overwrite an existing account. Do not pass passwords on the command line. On Windows use PowerShell Copy-Item and New-Item if needed. Visit /login and sign in. The authenticated Blade/ES-module workspace connects to the JSON API and supports branch selection, inventory totals, receive, roast, blend, brew consumption and waste. Uncertain requests can be retried with the same operation ID within the open page; durable recovery across reloads is not implemented. The final Vue/Inertia interface is not yet available.

Run `php tests/smoke.php` after migration. HTTP integration and real-browser tests use a fresh disposable database and explicitly enabled fixtures; see CI. Never run fixtures against a real workspace.

## HTTP API (same-origin, session cookies)

See [API reference](../../docs/HTTP-API.md). Use CSRF tokens for writes and only authenticated server-derived identity. All weights are integer milligrams and money integer rials.

## Deployment limitations

Not a production installation. SQLite reference storage only. Composer lockfile still outstanding. Owner-only branch creation, member reassignment, role changes and deactivation are available. Self-service invitations, registration, password recovery, MFA, final UI, MySQL migrations, backup and security review remain outstanding. In a future HTTPS deployment set APP_ENV=production, APP_DEBUG=false and SESSION_SECURE_COOKIE=true, use a unique APP_KEY and isolate the public document root. Never serve the project root or .env, never use artisan serve in production. Review throttling, host/proxy trust and cookie settings before deployment.

## Staff and branch management
Open the management link in the authenticated workspace as an organization-wide owner. Change organization name, create branches, and manage existing staff memberships. Create new staff accounts using a trusted local administrator terminal:

```bash
php artisan dn:staff ORGANIZATION_ID BRANCH_ID staff@example.com "Staff name" barista
```
The command prompts privately for the password and refuses existing accounts. This is a local provisioning tool, not an invitation flow. Changes are recorded in the workspace audit table. Do not share production passwords or use the CI fixtures. Operation status can be queried through the authenticated API with its original operation ID; this does not restore a pending request after browser reload.

## Roast Studio
The authenticated `/studio/roast` page introduces Vue 3, Inertia 3, TypeScript and Vite. Run `npm install`, `npm run typecheck`, `npm test` and `npm run build` in this directory before opening it. The previous workspace remains available. Analysis is page-local and does not change stock; see [Roast Studio](../../docs/ROAST-STUDIO.md).

Roast Studio also supports attaching an immutable temperature profile to an existing roast batch. Historical input/output weights are derived from stock movements. Profile storage does not post stock movements.

## Coffee analysis tools
Roast Studio now supports a same-branch saved reference overlay and elapsed-time comparison. The new authenticated `/studio/brew` page computes beverage/water ratios and estimated extraction yield locally; it also attaches measurements to committed brew operations and displays historical coffee cost. It does not create new inventory consumption or persist reusable recipes. See [Brew Studio](../../docs/BREW-STUDIO.md).
