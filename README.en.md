<div align="center">

<img src="docs/assets/hero.svg" width="100%" alt="DanehNegar — From bean to business">

# DanehNegar · دانه‌نگار

**FROM BEAN TO BUSINESS**

[![Application CI](https://github.com/AminAskariX/DanehNegar/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/AminAskariX/DanehNegar/actions/workflows/ci.yml)
[![cPanel preview](https://github.com/AminAskariX/DanehNegar/actions/workflows/cpanel-preview.yml/badge.svg?branch=main)](https://github.com/AminAskariX/DanehNegar/actions/workflows/cpanel-preview.yml)
![Stage](https://img.shields.io/badge/stage-development-C9A77C)
![Locale](https://img.shields.io/badge/locale-fa--IR-305C4F)
[![Stars](https://img.shields.io/github/stars/AminAskariX/DanehNegar)](https://github.com/AminAskariX/DanehNegar/stargazers)

[فارسی](README.md) · [English](README.en.md) · [Roadmap](docs/ROADMAP.md) · [Issues](https://github.com/AminAskariX/DanehNegar/issues)

</div>

## Coffee, expressed in data

DanehNegar is an independently developed Persian-first workspace for Iranian roasteries, cafés, baristas and quality teams. Track coffee from receipt through roasting, blending, brewing, ingredient consumption and historical sales. Persian RTL, Jalali dates in Asia/Tehran, toman display, localized digits and persistent themes are part of the design.

> **Development Preview.** The server application includes session authentication, organization and branch scopes, persistent data and a connected UI. Tested components are not a production readiness guarantee, a formal accounting system, or a full payment POS.

## Modules

| Module | Available capabilities |
|---|---|
| Inventory & Cost Engine | Receipts, roasting, blending, consumption, waste, weighted-average inventory cost and movement ledger |
| [Roast Studio](docs/ROAST-STUDIO.md) | CSV curves, BT/ET/RoR, loss, DTR, batch profiles and reference comparisons |
| [Brew Studio](docs/BREW-STUDIO.md) | Ratios, measured TDS, estimated extraction yield and committed brew records |
| [Recipe Library](docs/RECIPE-LIBRARY.md) | Reusable immutable targets from measured sessions |
| [Sensory Lab](docs/SENSORY-LAB.md) | Internal descriptive intensity, descriptors and radar comparisons; not official SCA/CVA |
| [Water Lab](docs/WATER-LAB.md) | Hardness, alkalinity, saved profiles and volumetric mixing estimates |
| [Coffee Passport](docs/COFFEE-PASSPORT.md) | Declared provenance and inventory-derived batch lineage |
| [Cafe Manager](docs/CAFE-MANAGER.md) | Atomic multi-item orders, historical receipts and coffee consumption |
| [Ingredient Engine](docs/INGREDIENT-ENGINE.md) | Purchases, recipe consumption, waste and non-coffee stock |
| [Menu Versioning](docs/MENU-VERSIONING.md) | Immutable revisions, retirement and historical price retention |
| [Analytics](docs/CAFE-REPORTS.md) | Tehran-local sales, Jalali ranges, CSV, cost and waste |
| [Device Hub](docs/DEVICE-HUB.md) | Scale simulator, CSV, live weight/flow and experimental read-only DN Scale v1 Web Bluetooth; no hardware validation |
| [Workspace](docs/DESIGN-SYSTEM.md) | Branch dashboard, roles, shared navigation and persistent themes |

[Artisan integration](docs/ARTISAN-INTEGRATION.md): native JSON and CSV roast profile import and explicit attachment to an existing batch.

## Architecture

Laravel 13, Vue 3, Inertia 3, TypeScript and Vite coexist with the earlier Blade/ES module inventory screens. The server stores integer milligrams and rials, thousandths of millilitres, and whole counts. It validates authorization, transaction boundaries, stock conservation and idempotent operations. Sales revenue is not proof of payment; estimated contribution is not net profit.

## Local server quick start

Requirements: 64-bit PHP 8.4, Composer 2, Node.js 22, npm, PDO SQLite and Laravel extensions. Backup/update tools also need OpenSSL, Sodium and ZIP.

```bash
git clone https://github.com/AminAskariX/DanehNegar.git
cd DanehNegar/server/laravel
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

The provisioning command prompts privately for the owner's password. Open [localhost:8000/login](http://127.0.0.1:8000/login). Windows users may use PowerShell equivalents of cp and touch. Keep development servers on loopback.

### Independent browser prototype

```bash
# From the repository root
python -m http.server 8080 --bind 127.0.0.1
```

Open [localhost:8080](http://127.0.0.1:8080). This earlier prototype uses local browser storage and JSON export; it is separate from the server application and does not synchronize with it.

## Deployment and data protection

| Component | Status |
|---|---|
| [Database engines](docs/MYSQL-DEPLOYMENT.md) | SQLite default; MySQL 8.4 and MariaDB 10.11 full CI, experimental opt-in |
| [SQLite transfer](docs/SQLITE-TRANSFER.md) | Offline copy into an empty matching destination |
| [cPanel preview](docs/CPANEL-PREVIEW.md) | Built vendor/assets, token-protected web installer, tested locally with MariaDB |
| [Server operator](docs/SERVER-OPERATOR.md) | Independent token, maintenance, encrypted backup/download/authentication |
| [Backup & restore](docs/BACKUP-RESTORE.md) | AES-256-GCM, independent key, offline empty-target CLI restore, 8 MiB JSON cap |
| [Signed preflight](docs/UPDATE-PREFLIGHT.md) | Ed25519, SHA-256, revision and ZIP validation |
| [Private staging](docs/UPDATE-STAGING.md) | Verified extraction, file hashes, backup and migration plan |
| [Migration rehearsal](docs/UPDATE-REHEARSAL.md) | Disposable SQLite, historical data/schema comparison and HTTP health |
| [Release switch](docs/UPDATE-SWITCH.md) | Experimental atomic pointer and pre-traffic abort; isolated two-version HTTP fixture; not wired into production |

Find the preview ZIP under Artifacts in a successful [cPanel workflow](https://github.com/AminAskariX/DanehNegar/actions/workflows/cpanel-preview.yml) (limited retention). Read the deployment guide first. Never put private source, database backups or .env under the document root. Real Apache/cPanel deployment, reproducible dependency locks, production security review and live upgrade/rollback remain outstanding.

## Verification

```bash
# Repository root
node --test tests/*.test.mjs server/laravel/tests/workspace.test.mjs
php server/tests/run.php
php server/tests/sqlite.php
php server/tests/concurrent.php
php server/tests/release_preflight.php
php server/tests/release_switch.php

# Laravel directory
cd server/laravel
npm run typecheck
npm test
npm run build
php tests/smoke.php
```

The [CI workflows](https://github.com/AminAskariX/DanehNegar/actions) also exercise real browsers, tenant boundaries, concurrency, migration, backup/restore and packaged installer scenarios with disposable databases. Never run fixtures against a real workspace. See [test report](docs/TEST-REPORT.md), [API reference](docs/HTTP-API.md), [architecture](docs/ARCHITECTURE.md) and [roadmap](docs/ROADMAP.md).

## Roadmap and contribution

Next: production-safe release runtime and rollback, engine-specific migration rehearsal, Device Hub, server offline synchronization, consistent frontend, staff invitations and password recovery, security/performance review and stable release.

Submit reproducible [issues](https://github.com/AminAskariX/DanehNegar/issues); use private contact via [the maintainer website](https://AminAskariX.ir) for sensitive security reports. [Beanconqueror](https://github.com/graphefruit/Beanconqueror) is acknowledged as conceptual inspiration, not a fork, translation or affiliation.

**License:** a formal license has not yet been added. Public source visibility does not grant redistribution rights.

---

<div align="center">

<img src="icon.svg" width="56" alt="DanehNegar mark">

طراحی و برنامه‌نویسی: **م. امین عسکری | [AminAskariX.ir](https://AminAskariX.ir)**

**PERSIAN ROOTS. DIGITAL FUTURE.**

<p dir="rtl">ریشه‌های ایرانی، آینده دیجیتال.</p>

[GitHub](https://github.com/AminAskariX) · [Website](https://AminAskariX.ir)

</div>
