<div align="center">

<img src="docs/assets/hero.svg" width="100%" alt="DanehNegar — From bean to business">

# دانه‌نگار · DanehNegar

**FROM BEAN TO BUSINESS**

![Persian RTL](https://img.shields.io/badge/Persian-RTL-305C4F)
![Jalali](https://img.shields.io/badge/Calendar-Jalali-305C4F)
![Self hosted](https://img.shields.io/badge/Self--hosted-C9A77C)
![Artisan](https://img.shields.io/badge/Artisan-JSON%20%2F%20CSV-305C4F)

[فارسی](README.md) · [English](README.en.md) · [راهنمای نصب / Installation](docs/CPANEL-PREVIEW.md) · [راهنمای کاربر / User guide](docs/USER-GUIDE.md)

</div>

## Coffee, expressed in data

**DanehNegar is a Persian-first workspace for roasteries, cafés, baristas and coffee businesses.** Connect green coffee purchases, production batches, brewing, ingredient consumption and sales in one workspace. RTL, Jalali dates, toman display, localized digits and light/dark themes are built into the experience.

This is a development preview for evaluation. A stable release is not available yet.

## Your coffee workspace

<img src="docs/assets/roast-studio.svg" width="100%" alt="Illustration of roast profiling and Artisan import">

**Roast with insight:** bean and environment temperature curves, rate of rise, weight loss, development time and reference profile comparison.

<img src="docs/assets/cafe-workspace.svg" width="100%" alt="Illustration of the cafe workspace and inventory">

**Run your café:** menu, orders, stock, ingredients and cost visibility. These are feature illustrations, not live screenshots or operational data.

## Features

| Module | What you can do |
|---|---|
| Inventory & Cost | Receive, roast, blend, consume and record waste; track weighted-average cost |
| [Roast Studio](docs/ROAST-STUDIO.md) | BT/ET/RoR, loss, DTR, batch profiles, references and Artisan imports |
| [Brew Studio](docs/BREW-STUDIO.md) | Ratios, TDS, estimated extraction yield and measured brew sessions |
| [Recipe Library](docs/RECIPE-LIBRARY.md) | Save and reuse targets from recorded sessions |
| [Sensory Lab](docs/SENSORY-LAB.md) | Descriptive intensity, tasting notes and radar comparisons |
| [Water Lab](docs/WATER-LAB.md) | Hardness, alkalinity, profiles and blending estimates |
| [Coffee Passport](docs/COFFEE-PASSPORT.md) | Declared provenance and batch lineage |
| [Cafe Manager](docs/CAFE-MANAGER.md) | Menus, multi-item orders, receipts and inventory consumption |
| [Ingredient Engine](docs/INGREDIENT-ENGINE.md) | Purchases, recipe consumption, packaging and waste |
| [Analytics](docs/CAFE-REPORTS.md) | Sales, costs, Jalali periods, waste and CSV |
| [Device Hub](docs/DEVICE-HUB.md) | Scale simulator, live weight/flow, CSV and experimental DN Scale v1 BLE |
| Workspace | Organizations, branches, roles, dashboard and persistent themes |
| [Data management](docs/BACKUP-RESTORE.md) | Encrypted backups, maintenance and offline restore |

## From bean to business

```mermaid
flowchart LR
    A["Green coffee"] --> B["Inventory"]
    B --> R["Record roast production"]
    R --> E["Roasted lots"]
    R --> C["Roast Studio"]
    D["Artisan JSON / CSV"] --> C
    E --> F["Blend & Brew"]
    E --> G["Cafe orders"]
    H["Ingredients"] --> G
    F --> I["Quality & Passport"]
    G --> J["Sales & Cost reports"]
    I --> J
```

Recorded sales do not verify payment; estimated contribution is not net accounting profit. Internal sensory assessments are not official SCA/CVA scores.

## Artisan integration

<img src="docs/assets/device-artisan.svg" width="100%" alt="Artisan profile exchange illustration">

```mermaid
flowchart LR
    A["Artisan Desktop"] --> B["Export folder"]
    B --> C["Choose JSON / CSV"]
    C --> D["Review curves & events"]
    D --> E["Select existing roast batch"]
    E --> F["Save profile"]
```

Export Artisan JSON or native CSV. Choose a file in Roast Studio, or select a local export folder and refresh its listing. BT/ET, C/F units and CHARGE, Dry End, First Crack and DROP are read from the profile. Attaching it to an existing roast batch preserves historical stock weights and costs without consuming inventory again.

The integration currently uses exported files, not a live Artisan connection. Commercial scale compatibility has not been validated. [Artisan guide](docs/ARTISAN-INTEGRATION.md)

## Installation

### Shared hosting / cPanel — no SSH required

Requirements: PHP 8.4, HTTPS, a new empty MySQL or MariaDB database, necessary PHP extensions and a private directory alongside public_html.

1. Download the preview ZIP from Artifacts on the [cPanel package page](https://github.com/AminAskariX/DanehNegar/actions/workflows/cpanel-preview.yml) (GitHub login may be needed).
2. Extract into the hosting account root. Keep danehnegar-private alongside, never inside, public_html.
3. Create an empty database and its authorized database user.
4. Create install.token inside the private danehnegar-private/server/laravel directory with 64 random hexadecimal characters and permissions 0600.
5. Open /install.php over HTTPS, enter database settings and create the owner.
6. Sign in at /login and manage your workspace.

Composer and Node.js are not needed on the host for the built ZIP. This is a preview installer; read the [full installation guide](docs/CPANEL-PREVIEW.md), [database requirements](docs/MYSQL-DEPLOYMENT.md) and [backup guide](docs/BACKUP-RESTORE.md) before use.

### Local installation from source

Requirements: 64-bit PHP 8.4, Composer 2, Node.js 22, npm, PDO SQLite and Laravel extensions. The following uses a Bash-compatible shell.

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

The owner command prompts privately for a password. Visit [127.0.0.1:8000/login](http://127.0.0.1:8000/login). On Windows, use PowerShell equivalents of cp and touch. Keep the development server off the public internet.

## Getting started

1. Sign in and choose your branch.
2. Receive a coffee lot into inventory.
3. Record a roast batch, then attach its profile in Roast Studio.
4. Record brew consumption and complete the measured session in Brew Studio.
5. Set up menu items and ingredients, then record café orders.
6. Review reports and keep encrypted backups.

[User guide](docs/USER-GUIDE.md) · [Server operator guide](docs/SERVER-OPERATOR.md)

## Documentation and contact

| Guide | Purpose |
|---|---|
| [Device Hub](docs/DEVICE-HUB.md) | Scale capture and CSV |
| [Artisan](docs/ARTISAN-INTEGRATION.md) | File and folder import |
| [Backup & restore](docs/BACKUP-RESTORE.md) | Protect business data |
| [Developer guide](docs/DEVELOPER-GUIDE.md) | Architecture and development |
| [Issues](https://github.com/AminAskariX/DanehNegar/issues) | Suggestions and feedback |

DanehNegar is independent, conceptually inspired by coffee tools such as Beanconqueror, and is not a fork or affiliated product of Beanconqueror or Artisan. A formal license has not yet been added. Public source visibility does not grant redistribution rights.

---

<div align="center">

<img src="icon.svg" width="52" alt="DanehNegar">

**از دانه تا کسب‌وکار · FROM BEAN TO BUSINESS**

طراحی و برنامه‌نویسی: **م. امین عسکری | [AminAskariX.ir](https://AminAskariX.ir)**

**PERSIAN ROOTS. DIGITAL FUTURE.**

<p dir="rtl">ریشه‌های ایرانی، آینده دیجیتال.</p>

[GitHub](https://github.com/AminAskariX) · [Website](https://AminAskariX.ir)

</div>
