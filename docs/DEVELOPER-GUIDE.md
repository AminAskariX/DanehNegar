# Developer guide

This document is for contributors and maintainers. The main README is intentionally product-oriented.

## Architecture and repository
Laravel 13 / Vue 3 / Inertia 3 / TypeScript and Vite. PHP domain primitives in server/src, database schemas in server/database, the application in server/laravel, packaging in server/deploy, domain tests in server/tests and browser/TypeScript tests in server/laravel/tests. The root static prototype is independent.

[Architecture](ARCHITECTURE.md) · [HTTP API](HTTP-API.md) · [Concurrency](SERVER-CONCURRENCY.md) · [Roadmap](ROADMAP.md) · [Test report](TEST-REPORT.md)

## Development
Follow the local installation in the main README. Use a disposable database for every fixture. Never seed or run migration rehearsals against production. The browser-only prototype can be served separately from the repository root with python -m http.server 8080 --bind 127.0.0.1.

## Verification

```bash
node --test tests/*.test.mjs server/laravel/tests/workspace.test.mjs
php server/tests/run.php
php server/tests/sqlite.php
php server/tests/concurrent.php
php server/tests/release_preflight.php
php server/tests/release_switch.php
php server/tests/release_assets.php
cd server/laravel
npm run typecheck
npm test
npm run build
php tests/smoke.php
```

[Application CI and browser tests](https://github.com/AminAskariX/DanehNegar/actions/workflows/ci.yml) and [packaged installer / rehearsal CI](https://github.com/AminAskariX/DanehNegar/actions/workflows/cpanel-preview.yml) cover the disposable environments. Current execution status belongs in Actions and the test report, not product README.

## Deployment engineering
[MySQL/MariaDB](MYSQL-DEPLOYMENT.md), [SQLite transfer](SQLITE-TRANSFER.md), [signed preflight](UPDATE-PREFLIGHT.md), [staging](UPDATE-STAGING.md), [rehearsal](UPDATE-REHEARSAL.md), [release switch](UPDATE-SWITCH.md). Live activation/rollback is not connected to the production hosting entrypoint. Dependency locks, real-host validation, security/performance review and stable release remain outstanding.

## Documentation maintenance
The main READMEs describe installation, user-visible functionality, and actual limitations. Feature illustrations are labeled as such. Keep test results in TEST-REPORT.md and update ROADMAP.md separately. Do not present simulations, proposed integrations or tests as hardware compatibility.

## Edition policy
Read [LICENSE](../LICENSE), [AGENTS.md](../AGENTS.md) and [commercial edition policy](COMMERCIAL-EDITION.md). Run `php server/tests/edition_policy.php` for the policy checks. Public builds have no commercial trust root. Keep owner signing credentials and paid features outside the public repository.
