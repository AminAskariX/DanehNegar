<div align="center">

<img src="docs/assets/hero.svg" width="100%" alt="DanehNegar — From bean to business">

# دانه‌نگار · DanehNegar

**FROM BEAN TO BUSINESS**

![Persian RTL](https://img.shields.io/badge/Persian-RTL-305C4F)
![Jalali](https://img.shields.io/badge/Calendar-Jalali-305C4F)
![Community](https://img.shields.io/badge/Community-Local%20only-C9A77C)
![Artisan](https://img.shields.io/badge/Artisan-JSON%20%2F%20CSV-305C4F)

[فارسی](README.md) · [English](README.en.md) · [مجوز / License](LICENSE) · [راهنمای کاربر / User guide](docs/USER-GUIDE.md)

</div>

<div dir="rtl">

## قهوه، به زبان داده

**دانه‌نگار فضای کار یکپارچه و فارسی‌محور برای رستری‌ها، کافه‌ها، باریستاها و فعالان صنعت قهوه ایران است.** از خرید دانه سبز تا رست، ترکیب، دم‌آوری و فروش، اطلاعات محصول و هزینه در یک چرخه به هم متصل می‌شوند. رابط راست‌چین، تاریخ شمسی، تومان، ارقام فارسی و تم روشن و تیره در قلب تجربه کاربری قرار دارند.

این نسخه Community پیش‌نمایش توسعه برای استفاده شخصی، آموزشی و ارزیابی غیرتجاری روی localhost است؛ انتشار پایدار هنوز ارائه نشده است.

## فضای کار قهوه شما

</div>

<img src="docs/assets/roast-studio.svg" width="100%" alt="Illustration of Roast Studio with BT, ET, development time and Artisan import">

<div dir="rtl">

**رست دقیق‌تر:** منحنی دمای دانه و محیط، نرخ افزایش دما، افت وزن، زمان توسعه، مقایسه رست مرجع و اتصال پروفایل آرتیسان به بچ تولید.

</div>

<img src="docs/assets/cafe-workspace.svg" width="100%" alt="Illustration of Cafe Manager with order, stock and cost overview">

<div dir="rtl">

**مدیریت کسب‌وکار:** ثبت ورود مواد، ردیابی بچ، منوی کافه، سفارش چندمحصولی، مصرف خودکار مواد اولیه، گزارش فروش و هزینه. تصاویر این صفحه تصویرسازی معرفی قابلیت‌ها هستند، نه اسکرین‌شات واقعی یا داده عملیاتی.

## امکانات برنامه

| بخش | کاربرد |
|---|---|
| انبار و هزینه | ورود دانه، تولید بچ رست، ترکیب درصدی، مصرف و ضایعات؛ محاسبه بهای میانگین موزون |
| [استودیو رست](docs/ROAST-STUDIO.md) | تحلیل BT/ET/RoR، افت وزن، DTR، مقایسه پروفایل و ورود فایل Artisan |
| [استودیو دم‌آوری](docs/BREW-STUDIO.md) | نسبت قهوه و آب، TDS، بازده تخمینی عصاره‌گیری و سوابق دم‌آوری |
| [کتابخانه دستور](docs/RECIPE-LIBRARY.md) | ذخیره دستور از جلسه ثبت‌شده و استفاده دوباره از اهداف |
| [آزمایشگاه حسی](docs/SENSORY-LAB.md) | ثبت شدت ویژگی‌ها، توصیف طعم و مقایسه راداری |
| [آزمایشگاه آب](docs/WATER-LAB.md) | سختی، قلیائیت، پروفایل آب و تخمین ترکیب حجمی |
| [شناسنامه قهوه](docs/COFFEE-PASSPORT.md) | منشأ اعلامی دانه، تاریخچه محموله، ترکیب، رست و مصرف |
| [مدیریت کافه](docs/CAFE-MANAGER.md) | منو، سبد چندمحصولی، ثبت سفارش و رسید، کسر موجودی |
| [مواد اولیه](docs/INGREDIENT-ENGINE.md) | خرید، مصرف دستورها، کنترل شیر، سیروپ و بسته‌بندی، ضایعات |
| [گزارش مدیریتی](docs/CAFE-REPORTS.md) | فروش روزانه و ماه شمسی، هزینه، ضایعات و خروجی CSV |
| [مرکز تجهیزات](docs/DEVICE-HUB.md) | شبیه‌ساز ترازو، نمودار وزن و جریان، CSV و پروتکل آزمایشی Bluetooth DN Scale v1 |
| داشبورد و تیم | سازمان، شعبه، نقش مالک/مدیر/رستر/باریستا/مشاهده‌گر و تم یکپارچه |
| [مدیریت داده](docs/BACKUP-RESTORE.md) | پشتیبان رمزنگاری‌شده، مدیریت نگهداری و بازیابی آفلاین |

## از ورود دانه تا فروش

</div>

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

<div dir="rtl">

در دانه‌نگار، مقدار موجودی و بهای تمام‌شده بر پایه عملیات ثبت‌شده محاسبه می‌شوند. گزارش فروش به معنی تأیید پرداخت یا سود خالص حسابداری نیست. ارزیابی حسی داخلی نیز جایگزین استاندارد رسمی SCA/CVA نیست.

## اتصال به آرتیسان

</div>

<img src="docs/assets/device-artisan.svg" width="100%" alt="Artisan profile exchange illustration">

```mermaid
flowchart LR
    A["Artisan Desktop"] --> B["Export folder"]
    B --> C["Choose JSON / CSV"]
    C --> D["Review curves & events"]
    D --> E["Select existing roast batch"]
    E --> F["Save profile"]
```

<div dir="rtl">

از Artisan خروجی JSON یا CSV بگیرید. در استودیو رست فایل را مستقیم انتخاب کنید یا پوشه خروجی را باز کنید و فهرست فایل‌ها را تازه‌سازی کنید. دمای BT/ET، واحد C/F و رویدادهای CHARGE، Dry End، First Crack و DROP خوانده می‌شوند. در صورت اتصال به بچ موجود، وزن و هزینه تاریخی انبار حفظ می‌شود و مصرف دوباره ثبت نمی‌شود.

ارتباط فعلی از طریق فایل خروجی است؛ دریافت زنده Artisan و پشتیبانی از برندهای تجاری ترازو هنوز ارائه نشده‌اند. [راهنمای کامل اتصال آرتیسان](docs/ARTISAN-INTEGRATION.md)

## نصب برنامه

### انتخاب نسخه

نسخه **Community** رایگان، سورس‌قابل‌مشاهده و صرفاً برای یادگیری، ارزیابی و استفاده شخصی غیرتجاری روی localhost است. میزبانی عمومی، استفاده در عملیات واقعی کسب‌وکار و فروش بدون مجوز کتبی مالک مجاز نیست. نسخه تجاری و امکانات Premium در اختیار مالک محفوظ‌اند و هنوز عرضه نشده‌اند.

نصب روی هاست عمومی فقط برای نسخه تجاری مجاز مالک پیش‌بینی شده است. [راهنمای استقرار مجاز](docs/COMMERCIAL-EDITION.md) · [مجوز Community](LICENSE)

### نصب محلی از سورس

PHP 8.4 (۶۴ بیتی)، Composer 2، Node.js 22، npm، PDO SQLite و افزونه‌های Laravel لازم است. دستورها در Linux/macOS یا محیط سازگار با Bash اجرا می‌شوند.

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

حساب مالک را هنگام اجرای دستور provision ایجاد کنید. رمز در ترمینال به صورت خصوصی درخواست می‌شود. سپس [127.0.0.1:8000/login](http://127.0.0.1:8000/login) را باز کنید. در Windows از معادل PowerShell برای cp و touch استفاده کنید. سرور توسعه را روی اینترنت عمومی قرار ندهید.

## شروع کار

1. وارد حساب مالک شوید و از داشبورد شعبه موردنظر را انتخاب کنید.
2. در انبار محموله دانه سبز یا رست‌شده را ثبت کنید.
3. برای رست، بچ تولید را ثبت و در Roast Studio پروفایل آن را اضافه کنید.
4. برای دم‌آوری، مصرف واقعی را در انبار ثبت و اندازه‌گیری‌ها را در Brew Studio تکمیل کنید.
5. در کافه، منو و مواد اولیه را تعریف و سفارش‌ها را ثبت کنید.
6. گزارش‌ها را بررسی کنید و پشتیبان خصوصی تهیه کنید.

[راهنمای گام‌به‌گام کاربر](docs/USER-GUIDE.md) · [راهنمای مدیریت سرور](docs/SERVER-OPERATOR.md)

## اطلاعات بیشتر

| راهنما | موضوع |
|---|---|
| [دستگاه‌ها](docs/DEVICE-HUB.md) | ترازو، ثبت وزن و بازخوانی CSV |
| [Artisan](docs/ARTISAN-INTEGRATION.md) | واردکردن فایل و پوشه خروجی |
| [پشتیبان و بازیابی](docs/BACKUP-RESTORE.md) | نگهداری امن اطلاعات |
| [معماری و توسعه](docs/DEVELOPER-GUIDE.md) | راهنمای توسعه‌دهندگان |
| [پیشنهاد و گزارش مشکل](https://github.com/AminAskariX/DanehNegar/issues) | ارتباط درباره پروژه |

دانه‌نگار با الهام مفهومی از ابزارهای ثبت تجربه قهوه مانند Beanconqueror توسعه یافته و فورک یا محصول وابسته به Beanconqueror یا Artisan نیست. [مجوز اختصاصی Community](LICENSE) اجازه استفاده محلی غیرتجاری و توسعه در همان چارچوب را می‌دهد. حقوق تجاری، انتشار وب و اعطای مجوز جداگانه برای مالک محفوظ‌اند. برای کسب مجوز تجاری: [AminAskariX.ir](https://AminAskariX.ir).

</div>

---

<div align="center">

<img src="icon.svg" width="52" alt="DanehNegar">

**از دانه تا کسب‌وکار · FROM BEAN TO BUSINESS**

طراحی و برنامه‌نویسی: **م. امین عسکری | [AminAskariX.ir](https://AminAskariX.ir)**

**PERSIAN ROOTS. DIGITAL FUTURE.**

<p dir="rtl">ریشه‌های ایرانی، آینده دیجیتال.</p>

[GitHub](https://github.com/AminAskariX) · [Website](https://AminAskariX.ir)

</div>
