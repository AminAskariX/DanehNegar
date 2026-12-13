<div align="center">

<img src="docs/assets/hero.svg" width="100%" alt="DanehNegar — From bean to business">

# DanehNegar · دانه‌نگار

**A Persian-first coffee workspace, from bean to business.**

[![CI](https://github.com/AminAskariX/DanehNegar/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/AminAskariX/DanehNegar/actions/workflows/ci.yml)
![Stage](https://img.shields.io/badge/stage-development-D3B68C?style=flat-square)
[فارسی](README.md) · [Roadmap](docs/ROADMAP.md) · [Architecture](docs/ARCHITECTURE.md)

</div>

## Why DanehNegar?

Coffee work involves more than logging a brew. A roastery needs to know where a lot came from, what it lost during roasting, where it went, and how much the remaining stock is worth. DanehNegar brings those records into one Persian-first workspace designed for Iranian roasteries, cafés, baristas, and quality teams.

> Development prototype, not a production or formal accounting system. Current UI data lives in the browser. A separate server prototype now has session authentication and scoped persistence; it is not connected to the original browser workspace.

## Available today

| Module | What it does |
|---|---|
| Inventory | Green and roasted lots, quantity and stock valuation |
| Roasting | Batch output, weight loss, ingredient and production costs |
| Blending | Two to thirty roasted components, percentages and cost transfer |
| Brewing | Dose, beverage mass, time, ratio and bean cost |
| Quality | Internal score and sensory notes (not an official SCA/CVA form) |
| Traceability | Stock movements, waste records and batch ancestry |
| Localization | Persian RTL, Jalali display in Asia/Tehran, toman and Persian/Arabic digits |
| Workspace | Responsive light/dark UI, initial PWA shell, validated JSON backups |

## Quick start

Requirements: Git, Python 3 and a modern browser. No database or package installation is needed for the current prototype.

```bash
git clone https://github.com/AminAskariX/DanehNegar.git
cd DanehNegar
python -m http.server 8080 --bind 127.0.0.1
```

Open [localhost:8080](http://localhost:8080). Create a test coffee lot, roast it, and brew from the resulting stock. Export a JSON backup from settings. On Windows, use `py -3` if needed.

Keep the development server bound to localhost. Local browser storage is not a durable backup; clearing site data can remove all records. Restoring replaces the current dataset. Do not rely on this prototype for critical production data.

## Technical design

The current JavaScript event domain is independent of the UI; the PHP foundation provides exact integer costing and a deny-by-default workspace policy. A SQLite reference adapter implements transactional inventory, idempotent operations, and a movement journal. It is not connected to the UI or an authentication layer. Prototype units are grams/toman; the target server uses milligrams/rials with exact conversion. Store UTC timestamps and display the Persian calendar in Asia/Tehran.

```bash
node --test tests/*.test.mjs
php server/tests/run.php
php server/tests/sqlite.php
php server/tests/concurrent.php
```

Node 22+ and 64-bit PHP 8.4+ with PDO SQLite are the target runtimes. For browser tests, run the local server in a separate terminal, install Python Playwright 1.51.0 and Chromium, and run `python tests/browser_smoke.py`. See [CI](https://github.com/AminAskariX/DanehNegar/actions) for actual results.

## Roadmap

| Stage | Scope | State |
|---|---|---|
| 0.1 | Local coffee domain and workspace | Prototype available |
| 0.2 | Server, organizations, branches and transactions | In development |
| 0.3 | Roast curves, profiles and analytics | Planned |
| 0.4 | Quality, water and café workflows | Planned |
| 0.5 | Device adapters and offline synchronization | Planned |
| 1.0 | Production hardening and deployment | Planned |

The working browser prototype remains independent. An initial [Laravel 13 application](server/laravel/README.md) and SQLite migration now exist; Session-based authentication and an initial workspace/inventory HTTP API have been added to the separate server. An interim Blade/ES module workspace connects to the API for five stock operations. An initial Vue/Inertia roast analysis page and owner-only organization management have been added; full UI migration and staff invitations remain planned. Hardware connections, official quality protocols, full accounting and multi-user hosting are not current features.

## Feedback and attribution

Open an [issue](https://github.com/AminAskariX/DanehNegar/issues) with a reproducible scenario, expected result and browser version. Do not publish sensitive security details; contact the maintainer privately via [the website](https://AminAskariX.ir).

DanehNegar is independently developed. [Beanconqueror](https://github.com/graphefruit/Beanconqueror) is an acknowledged conceptual inspiration for coffee record-keeping; this is not a fork, translation or affiliated product.

**License:** a formal license has not yet been added. Public source visibility does not grant redistribution rights.

---

<div align="center">

<img src="icon.svg" width="56" alt="DanehNegar mark">

Designed and developed by **[Amin Askari | AminAskariX.ir](https://AminAskariX.ir)**

**PERSIAN ROOTS. DIGITAL FUTURE.**

<p dir="rtl">ریشه‌های ایرانی، آینده دیجیتال.</p>

</div>

## Roast Studio
See [Roast Studio](docs/ROAST-STUDIO.md) for the initial Vue/Inertia page, CSV analysis, temperature curves, rate of rise, development metrics and persistent profiles attached to real roast batches. Check CI for build and browser verification.

## Coffee tools
- [Roast Studio](docs/ROAST-STUDIO.md): elapsed-time reference comparison, observed turning point and cursor.
- [Brew Studio](docs/BREW-STUDIO.md): water and beverage ratios, measured TDS and estimated extraction yield. Local analysis plus persistent measurements attached to committed inventory consumption, including historical coffee cost.

[Recipe Library](docs/RECIPE-LIBRARY.md): immutable reusable targets derived from measured brew sessions, scoped search and loading without copying observed TDS as a new measurement.

[Sensory Lab](docs/SENSORY-LAB.md): immutable scoped roast-batch assessments, internal descriptive intensity protocol, flavor descriptors and radar comparison. Not an official SCA score.

[Water Lab](docs/WATER-LAB.md): calcium/magnesium hardness, measured or bicarbonate-estimated alkalinity, scoped water profiles and volumetric blending estimates.

[Coffee Passport](docs/COFFEE-PASSPORT.md): scoped inventory-derived lineage, declared receipt provenance, historical costs and direct sensory records. No public certificate or verified geographic origin.

[Cafe Manager](docs/CAFE-MANAGER.md): fixed drink menu, single-item sales with cup count, atomic coffee stock consumption, historical receipt and estimated non-coffee costs. Not a complete POS/payment system.

Cafe Manager additionally supports atomic multi-item orders with grouped stock demand and cost-conserving receipt lines.

[Ingredient Engine](docs/INGREDIENT-ENGINE.md): weighted-average non-coffee inventory, immutable receipts and recipe-driven atomic consumption in multi-item orders.

[Menu versioning](docs/MENU-VERSIONING.md) and [sales reports](docs/CAFE-REPORTS.md): immutable revisions, retirement and historical Tehran-local sales aggregation.

[Design system and dashboard](docs/DESIGN-SYSTEM.md): shared navigation and persistent theme, branch inventory overview and authorized sales summary.

[Database compatibility](docs/MYSQL-DEPLOYMENT.md): SQLite default; full MySQL 8.4 and MariaDB 10.11 CI passed. [Experimental offline transfer](docs/SQLITE-TRANSFER.md) and [cPanel preview packaging](docs/CPANEL-PREVIEW.md). Production installer and stable release are not yet available.

The cPanel preview now includes an experimental token-protected web installer. See [deployment guide](docs/CPANEL-PREVIEW.md). Production readiness has not been established.

[Encrypted instance backup](docs/BACKUP-RESTORE.md): independent key, authenticated snapshots, and verified restore into an empty offline database. Server-operator CLI only; web management is not available yet.

[Private server operator console](docs/SERVER-OPERATOR.md): encrypted backup creation, download, authentication check and maintenance gate. No web restore or executable update yet.

[Signed update preflight](docs/UPDATE-PREFLIGHT.md): Ed25519 signature, SHA-256, revision and ZIP checks; no automatic installation.

[Private release staging](docs/UPDATE-STAGING.md): verified extraction, per-file inventory, pre-upgrade backup and append-only migration plan; no activation.

[Offline migration rehearsal](docs/UPDATE-REHEARSAL.md): isolated SQLite restore, candidate migrations and exact historical row checks; no automatic activation.

[Experimental release switch](docs/UPDATE-SWITCH.md): atomic pointer, lease, health gate and pre-traffic abort; not wired into the production entrypoint.
