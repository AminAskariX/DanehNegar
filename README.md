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

<div dir="rtl">

## قهوه، به زبان داده

**دانه‌نگار یک فضای کار مستقل و فارسی‌محور برای رستری، کافه، باریستا و تیم کنترل کیفیت است.** از ورود دانه و رهگیری بچ تا تحلیل رست، دم‌آوری، مصرف مواد اولیه، فروش و گزارش مدیریتی، اطلاعات در یک چرخه عملیاتی به هم متصل‌اند.

طراحی برای فارسی‌زبانان از ابتدا انجام شده است: رابط RTL، تاریخ شمسی، منطقه زمانی تهران، تومان، پذیرش ارقام فارسی و عربی و تم روشن/تیره/سیستم.

> **وضعیت: Development Preview.** برنامه سروری دارای احراز هویت، سازمان و شعبه، API و ذخیره دائمی است. هسته ماژول‌ها و مجموعه CI آزمون شده‌اند، اما هنوز نسخه پایدار، حسابداری رسمی، صندوق پرداخت کامل یا تأیید امنیت تولیدی منتشر نشده است.

## ماژول‌ها

| ماژول | قابلیت موجود |
|---|---|
| Inventory & Cost Engine | ورود، رست، ترکیب، مصرف، ضایعات، دفتر حرکت و بهای میانگین موزون |
| [Roast Studio](docs/ROAST-STUDIO.md) | تحلیل CSV، BT/ET/RoR، افت وزن، DTR، مقایسه منحنی و ثبت پروفایل بچ |
| [Brew Studio](docs/BREW-STUDIO.md) | نسبت‌ها، TDS، بازده تخمینی و ثبت اندازه‌گیری مرتبط با مصرف واقعی |
| [Recipe Library](docs/RECIPE-LIBRARY.md) | دستور قابل استفاده مجدد از جلسه واقعی، جست‌وجو و بارگذاری اهداف |
| [Sensory Lab](docs/SENSORY-LAB.md) | شدت حسی داخلی، توصیف طعم و مقایسه راداری؛ نه امتیاز رسمی SCA/CVA |
| [Water Lab](docs/WATER-LAB.md) | سختی و قلیائیت، پروفایل آب و تخمین ترکیب حجمی |
| [Coffee Passport](docs/COFFEE-PASSPORT.md) | منشأ اعلامی، شجره محموله و رهگیری هزینه و مصرف |
| [Cafe Manager](docs/CAFE-MANAGER.md) | منو و سفارش چندمحصولی، رسید تاریخی و کسر اتمیک موجودی |
| [Ingredient Engine](docs/INGREDIENT-ENGINE.md) | خرید، مصرف و ضایعات شیر، سیروپ و بسته‌بندی |
| [Menu Versioning](docs/MENU-VERSIONING.md) | نسخه ثابت قیمت/دستور، بایگانی و حفظ رسیدهای قدیمی |
| [Analytics](docs/CAFE-REPORTS.md) | فروش روزانه، دوره شمسی، هزینه و ضایعات، CSV |
| [Device Hub](docs/DEVICE-HUB.md) | شبیه‌ساز، CSV، وزن و جریان؛ آداپتور خواندنی آزمایشی DN Scale v1، بدون تأیید سخت‌افزار |
| [Workspace](docs/DESIGN-SYSTEM.md) | داشبورد شعبه، نقش‌های کاربری، ناوبری مشترک و تم پایدار |

[اتصال Artisan](docs/ARTISAN-INTEGRATION.md): ورود JSON و CSV بومی پروفایل رست و تحلیل محلی/ثبت روی بچ موجود.

## معماری و دقت داده

</div>

```mermaid
flowchart TD
    A["Persian RTL workspace"] --> B["Laravel 13 / Vue 3 / Inertia 3"]
    B --> C["Scoped API / session / RBAC"]
    C --> D["Inventory ledger and cost engine"]
    D --> E["Roast / Brew / Labs / Passport"]
    D --> F["Cafe orders / ingredients / reports"]
    D --> G["SQLite / MySQL / MariaDB"]
    G --> H["Encrypted backup / offline restore"]
```

<div dir="rtl">

مقادیر سروری وزن و پول به صورت عدد صحیح میلی‌گرم و ریال ذخیره می‌شوند؛ حجم مواد اولیه هزارم میلی‌لیتر و اقلام شمارشی به صورت عدد صحیح هستند. رابط مبلغ را به تومان و تاریخ را به شمسی نمایش می‌دهد. تراکنش، کنترل موجودی، شناسه تکرارپذیری و مجوز سازمان/شعبه در سرور بررسی می‌شوند.

فروش ثبت‌شده به معنی دریافت وجه نیست و مانده برآوردی فروش سود خالص حسابداری نیست. پروفایل کیفیت داخلی نیز گواهی رسمی محصول محسوب نمی‌شود.

## شروع سریع — برنامه سروری

نیازمندی‌ها: PHP 8.4 نسخه ۶۴ بیتی، Composer 2، Node.js 22، npm، PDO SQLite و افزونه‌های موردنیاز Laravel. برای پشتیبان و ابزار ارتقا OpenSSL، Sodium و ZIP نیز لازم‌اند. دستورهای زیر برای محیط توسعه محلی هستند:

</div>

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

<div dir="rtl">

رمز مالک در ترمینال به صورت خصوصی درخواست می‌شود. از [localhost:8000/login](http://127.0.0.1:8000/login) وارد شوید. در Windows معادل PowerShell برای cp و touch قابل استفاده است. سرور توسعه را روی اینترنت عمومی منتشر نکنید.

### پیش‌نمونه مستقل مرورگری

این رابط اولیه برای نمایش هسته محلی است و از برنامه Laravel و پایگاه سروری جداست. داده‌ها فقط در مرورگر ذخیره می‌شوند؛ همگام‌سازی سروری یا انتقال خودکار این داده‌ها وجود ندارد.

</div>

```bash
# From the repository root
python -m http.server 8080 --bind 127.0.0.1
```

<div dir="rtl">

[localhost:8080](http://127.0.0.1:8080) را باز کنید. برای داده‌های آزمایشی قبل از پاک کردن حافظه مرورگر، پشتیبان JSON بگیرید.

## استقرار، داده و امنیت

| بخش | وضعیت فعلی |
|---|---|
| [پایگاه داده](docs/MYSQL-DEPLOYMENT.md) | SQLite پیش‌فرض؛ MySQL 8.4 و MariaDB 10.11 در CI آزمون شده‌اند، opt-in آزمایشی |
| [انتقال SQLite](docs/SQLITE-TRANSFER.md) | انتقال آفلاین به مقصد خالی و هم‌نسخه |
| [نصب cPanel](docs/CPANEL-PREVIEW.md) | ZIP شامل vendor/build؛ نصب‌کننده فارسی توکن‌دار، آزمون نصب محلی MariaDB |
| [مدیریت سرور](docs/SERVER-OPERATOR.md) | توکن مستقل، نگهداری، ساخت و دانلود پشتیبان و بررسی اصالت |
| [پشتیبان و بازیابی](docs/BACKUP-RESTORE.md) | AES-256-GCM، کلید مستقل، بازیابی CLI در مقصد خالی؛ سقف ۸ MiB داده JSON |
| [امضای انتشار](docs/UPDATE-PREFLIGHT.md) | Ed25519، SHA-256، تطبیق نسخه و اعتبارسنجی ZIP |
| [آماده‌سازی](docs/UPDATE-STAGING.md) | استخراج خصوصی، هش هر فایل، پشتیبان و برنامه مهاجرت |
| [تمرین ارتقا](docs/UPDATE-REHEARSAL.md) | SQLite ایزوله، تطبیق داده/اسکیمای تاریخی و بررسی سلامت |
| [جابه‌جایی نسخه](docs/UPDATE-SWITCH.md) | اشاره‌گر اتمیک و لغو پیش از ترافیک؛ آزمایش HTTP ایزوله با دو نسخه کامل؛ بدون اتصال به مسیر تولیدی |

بسته آزمایشی cPanel از [Actions](https://github.com/AminAskariX/DanehNegar/actions/workflows/cpanel-preview.yml) در قسمت Artifacts قابل دریافت است (مدت نگهداری محدود). راهنمای نصب را پیش از استخراج بخوانید؛ فایل خصوصی و .env باید خارج از Document Root باشند. نصب واقعی روی Apache/cPanel، وابستگی‌های قفل‌شده و ممیزی تولیدی هنوز تأیید نشده‌اند.

## ساختار مخزن

</div>

```text
DanehNegar/
├── index.html / src/          Independent browser prototype
├── server/
│   ├── src/                   PHP domain and release primitives
│   ├── database/              SQLite and MySQL schemas
│   ├── laravel/               Authenticated web application
│   ├── deploy/                Packaging, installer and CI rehearsals
│   └── tests/                 Domain and concurrency tests
├── tests/                     JavaScript and browser tests
├── docs/                      Technical and operational guides
└── .github/workflows/         Application and cPanel CI
```

<div dir="rtl">

## آزمون‌ها

</div>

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

<div dir="rtl">

آزمون HTTP و مرورگر روی دیتابیس موقت، رقابت هم‌زمانی، انتقال و بازیابی سه موتور و نصب بسته در CI اجرا می‌شوند. هرگز fixtureهای CI را روی داده واقعی اجرا نکنید. [گزارش آزمون](docs/TEST-REPORT.md) و [اجرای زنده CI](https://github.com/AminAskariX/DanehNegar/actions) مرجع بررسی نتیجه هستند.

## نقشه راه

هسته انبار و ابزارهای تخصصی، مدیریت کافه و گزارش‌ها، بومی‌سازی، نصب آزمایشی و پشتیبان‌گیری پیاده‌سازی شده‌اند. اولویت‌های باقی‌مانده: ارتقای عملیاتی و مسیر بازگشت، تمرین مهاجرت هم‌موتور MySQL/MariaDB، Device Hub، همگام‌سازی آفلاین سروری، تکمیل فرانت‌اند، بازیابی رمز و دعوت کارکنان، ممیزی امنیت/کارایی و انتشار پایدار. جزئیات: [Roadmap](docs/ROADMAP.md) · [API](docs/HTTP-API.md) · [معماری](docs/ARCHITECTURE.md).

## مشارکت و مجوز

پیشنهادها و خطاها را با سناریوی قابل بازتولید در [Issues](https://github.com/AminAskariX/DanehNegar/issues) ثبت کنید. برای گزارش امنیتی حساس از مسیر خصوصی [وب‌سایت سازنده](https://AminAskariX.ir) هماهنگ کنید.

دانه‌نگار مستقل است؛ [Beanconqueror](https://github.com/graphefruit/Beanconqueror) الهام مفهومی در ثبت تجربه قهوه بوده است، نه فورک یا ترجمه و نه وابستگی رسمی. متن مجوز رسمی هنوز ثبت نشده؛ مشاهده عمومی سورس به تنهایی مجوز بازتوزیع یا استفاده تجاری نیست.

</div>

---

<div align="center">

<img src="icon.svg" width="56" alt="DanehNegar mark">

طراحی و برنامه‌نویسی: **م. امین عسکری | [AminAskariX.ir](https://AminAskariX.ir)**

**PERSIAN ROOTS. DIGITAL FUTURE.**

<p dir="rtl">ریشه‌های ایرانی، آینده دیجیتال.</p>

[GitHub](https://github.com/AminAskariX) · [Website](https://AminAskariX.ir)

</div>
