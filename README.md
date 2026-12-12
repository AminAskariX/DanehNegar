<div align="center">

<img src="docs/assets/hero.svg" width="100%" alt="DanehNegar — From bean to business">

# دانه‌نگار · DanehNegar

**سامانه فارسی‌محور مدیریت تخصصی قهوه؛ از دانه تا کسب‌وکار**

**A Persian-first coffee workspace for roasters, baristas and cafés.**

[![CI](https://github.com/AminAskariX/DanehNegar/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/AminAskariX/DanehNegar/actions/workflows/ci.yml)
![Stage](https://img.shields.io/badge/stage-development-D3B68C?style=flat-square)
![Locale](https://img.shields.io/badge/locale-fa--IR-305C4F?style=flat-square)
![Calendar](https://img.shields.io/badge/calendar-Jalali-305C4F?style=flat-square)
[![Stars](https://img.shields.io/github/stars/AminAskariX/DanehNegar?style=flat-square)](https://github.com/AminAskariX/DanehNegar/stargazers)

[English documentation](README.en.md) · [نقشه راه](docs/ROADMAP.md) · [معماری](docs/ARCHITECTURE.md) · [گزارش خطا](https://github.com/AminAskariX/DanehNegar/issues)

</div>

---

<div dir="rtl">

## قهوه، به زبان داده

دانه‌نگار از یک نیاز ساده شکل گرفته است: اطلاعات دانه، رست، عصاره‌گیری و هزینه نباید در دفترها و فایل‌های پراکنده گم شوند. هدف این پروژه ساخت یک فضای کار مستقل و یکپارچه برای صنعت قهوه ایران است؛ جایی که هر محموله شناسنامه دارد، هر تغییر موجودی قابل رهگیری است و تصمیم‌های روزانه بر اساس داده‌های واقعی گرفته می‌شوند.

دانه‌نگار برای فارسی‌زبانان از ابتدا طراحی شده است؛ نه به‌عنوان ترجمه یک رابط خارجی. تقویم شمسی، تومان، چیدمان راست‌به‌چپ و اصطلاحات آشنا بخشی از طراحی محصول هستند.

> **وضعیت توسعه:** نسخه فعلی پیش‌نمونه کاربردی است. برای استفاده تجاری، حسابداری رسمی یا ذخیره تنها نسخه اطلاعات حیاتی هنوز مناسب نیست. داده‌های پیش‌نمونه مرورگری در همان مرورگر ذخیره می‌شوند؛ نسخه سروری جداگانه با احراز هویت اولیه در دست توسعه است.

## برای چه کسانی؟

| مخاطب | ارزش پیشنهادی |
| --- | --- |
| رستری | مدیریت محموله، افت وزن، بهای تولید و رهگیری بچ |
| باریستا | ثبت دوز، وزن نوشیدنی، زمان و نسبت عصاره‌گیری |
| کافه | شناخت مصرف دانه، ضایعات و هزینه مواد اولیه |
| آزمایشگاه کیفیت | ثبت ارزیابی داخلی و تاریخچه نمونه‌ها |
| توسعه‌دهنده | هسته محاسباتی مستقل، آزمون‌پذیر و مستند |

## آنچه اکنون کار می‌کند

| حوزه | امکانات موجود |
| --- | --- |
| انبار | ورود دانه سبز و رست‌شده، مانده وزنی و ارزش موجودی |
| رست | انتقال موجودی، افت وزن، هزینه افزوده و تاریخچه بچ |
| ترکیب | تولید از ۲ تا ۳۰ محموله، درصد ترکیب، انتقال بهای اجزا |
| دم‌آوری | ثبت روش، دوز، خروجی، زمان، نسبت و هزینه قهوه |
| کیفیت | امتیاز داخلی و یادداشت حسی؛ نه فرم رسمی SCA/CVA |
| رهگیری | دفتر حرکت موجودی، ثبت ضایعات و شجره بچ |
| بومی‌سازی | تاریخ شمسی، زمان تهران، فارسی RTL، اعداد فارسی و عربی |
| تجربه کاربری | پوسته روشن/تاریک، طراحی واکنش‌گرا، PWA اولیه |
| داده | پشتیبان JSON، بازیابی اعتبارسنجی‌شده و ذخیره محلی |

## گردش کار واقعی

برای مثال، از یک محموله ۶۰ کیلوگرمی دانه سبز، ۱۰ کیلوگرم رست می‌شود. اگر خروجی ۸٫۴ کیلوگرم باشد، افت وزن ۱۶٪ است. موجودی سبز به ۵۰ کیلوگرم کاهش می‌یابد و یک بچ رست‌شده با بهای مواد مصرفی و هزینه تولید ایجاد می‌شود. همین بچ می‌تواند وارد ترکیب شود یا برای دم‌آوری مصرف شود؛ بدون ثبت دستی دوباره موجودی.

</div>

```mermaid
flowchart LR
  A["Green coffee"] --> B["Roast batch"]
  B --> C["Blend batch"]
  B --> D["Brew session"]
  C --> D
  B --> E["Quality record"]
  C --> E
  A --> F["Stock ledger"]
  B --> F
  C --> F
  D --> F
  G["Waste"] --> F
```

<div dir="rtl">

## شروع سریع

نسخه فعلی به نصب پایگاه داده یا Node برای اجرا نیاز ندارد. تنها Git، Python 3 و یک مرورگر به‌روز کافی است. در پوشه مخزن فرمان‌های زیر را اجرا کنید. در ویندوز، در صورت نیاز از `py -3` به جای `python` استفاده کنید.

</div>

```bash
git clone https://github.com/AminAskariX/DanehNegar.git
cd DanehNegar
python -m http.server 8080 --bind 127.0.0.1
```

<div dir="rtl">

سپس [localhost:8080](http://localhost:8080) را باز کنید. اجرای مستقیم فایل HTML با `file://` توصیه نمی‌شود. برای شروع، یک محموله آزمایشی ثبت کنید و از بخش تنظیمات پشتیبان JSON بگیرید.

**حریم داده:** پیش‌نمونه حساب کاربری یا همگام‌سازی ابری ندارد. پاک‌کردن داده سایت ممکن است اطلاعات را حذف کند. فایل بازیابی جایگزین داده فعلی می‌شود؛ پیش از بازیابی نسخه پشتیبان جداگانه تهیه کنید. سرور توسعه Python فقط روی loopback اجرا شود، نه اینترنت عمومی.

## مهندسی و کیفیت

هسته فعلی JavaScript و اجزای مستقل PHP از UI جدا شده‌اند. آداپتور مرجع SQLite ثبت تراکنشی ورود، رست، ترکیب، دم‌آوری و ضایعات را با دفتر موجودی و کنترل تکرار عملیات فراهم می‌کند؛ هنوز به UI، Laravel یا احراز هویت متصل نیست. طراحی سرور آینده بر پایه وزن صحیح میلی‌گرم، مبلغ صحیح ریال، نمایش تومان، ثبت زمان UTC و نمایش شمسی است. در پیش‌نمونه فعلی واحد پایه گرم و تومان است.

</div>

```text
DanehNegar/
├── index.html              Persian workspace
├── src/
│   ├── app.mjs             UI and local storage
│   ├── domain.mjs          Inventory and coffee rules
│   └── style.css           Design system
├── server/
│   ├── src/                PHP domain foundation
│   └── tests/              PHP verification
├── tests/                  Node and browser tests
├── docs/                   Architecture and roadmap
└── .github/workflows/      Continuous integration
```

<div dir="rtl">

### آزمون و توسعه

برای آزمون هسته، Node.js 22 و برای اجزای سرور PHP 8.4 نسخه ۶۴ بیتی و افزونه PDO SQLite نیاز است. اجرای مرورگر نیازمند Python و Playwright است؛ ابتدا سرور محلی را در ترمینال جداگانه اجرا کنید.

</div>

```bash
node --test tests/*.test.mjs
php server/tests/run.php
php server/tests/sqlite.php
php server/tests/concurrent.php
python -m pip install playwright==1.51.0
python -m playwright install chromium
python tests/browser_smoke.py
```

<div dir="rtl">

جزئیات بررسی‌ها در [GitHub Actions](https://github.com/AminAskariX/DanehNegar/actions) و [گزارش آزمون](docs/TEST-REPORT.md) قابل مشاهده است.

## نقشه راه

| مرحله | وضعیت |
| --- | --- |
| ۰.۱ · هسته و رابط فارسی | پیش‌نمونه موجود |
| ۰.۲ · سرور، کاربران و شعب | در دست توسعه |
| ۰.۳ · استودیو رست و تحلیل پروفایل | برنامه‌ریزی‌شده |
| ۰.۴ · آزمایشگاه کیفیت، آب و عملیات کافه | برنامه‌ریزی‌شده |
| ۰.۵ · تجهیزات و همگام‌سازی | برنامه‌ریزی‌شده |
| ۱.۰ · انتشار پایدار، امنیت و استقرار | برنامه‌ریزی‌شده |

پیش‌نمونه مرورگری فعلی مستقل است. زیرساخت اولیه Laravel 13 و Migration مرجع SQLite در [server/laravel](server/laravel/README.md) اضافه شده‌اند؛ ورود نشست‌محور و API اولیه فضای کار و موجودی نیز اضافه شده‌اند؛ فضای کار اولیه Blade/ES Modules با پنج فرم عملیاتی به API متصل شده است؛ صفحه اولیه Vue/Inertia برای تحلیل رست و مدیریت سازمان/شعب نیز اضافه شده‌اند؛ مهاجرت کامل رابط و دعوت آنلاین کارکنان باقی مانده‌اند. اتصال سخت‌افزار، کنترل کیفیت استاندارد، حسابداری کامل و نصب چندکاربره جزو قابلیت‌های فعلی نیستند.

## مشارکت

بازخورد رسترها و باریستاها برای توسعه محصول ضروری است. پیشنهادها و مشکلات را از طریق [Issues](https://github.com/AminAskariX/DanehNegar/issues) همراه با سناریوی واقعی، نتیجه مورد انتظار و نسخه مرورگر ثبت کنید. برای گزارش امنیتی، اطلاعات حساس را عمومی نکنید؛ ابتدا از مسیر ارتباطی [سازنده](https://AminAskariX.ir) هماهنگ کنید.

دانه‌نگار یک پروژه مستقل است. [Beanconqueror](https://github.com/graphefruit/Beanconqueror) از منابع الهام مفهومی در زمینه ثبت تجربه قهوه است؛ این پروژه فورک یا ترجمه آن نیست و وابستگی رسمی به آن ندارد.

**مجوز:** متن مجوز رسمی هنوز به مخزن اضافه نشده است؛ عمومی بودن سورس به‌تنهایی مجوز بازتوزیع یا استفاده تجاری محسوب نمی‌شود.

</div>

---

<div align="center">

<img src="icon.svg" width="56" alt="DanehNegar mark">

طراحی و برنامه‌نویسی: **م. امین عسکری | [AminAskariX.ir](https://AminAskariX.ir)**

**PERSIAN ROOTS. DIGITAL FUTURE.**

<p dir="rtl">ریشه‌های ایرانی، آینده دیجیتال.</p>

[GitHub](https://github.com/AminAskariX) · [Website](https://AminAskariX.ir)

</div>

## استودیو رست
[راهنمای تحلیل رست](docs/ROAST-STUDIO.md): نخستین صفحه Vue 3 / Inertia 3 برای تحلیل CSV، افت وزن، DTR و نمودار BT/ET/RoR؛ همچنین اتصال به بچ واقعی و ذخیره پروفایل در پایگاه داده. وضعیت build و مرورگر در CI قابل بررسی است.

## ابزارهای تخصصی
- [استودیو رست](docs/ROAST-STUDIO.md): مقایسه BT با پروفایل مرجع، نشانگر زمان، Turning Point مشاهده‌شده و شاخص‌های اختلاف.
- [استودیو دم‌آوری](docs/BREW-STUDIO.md): نسبت آب و نوشیدنی، TDS و بازده تخمینی عصاره‌گیری. تحلیل مستقل و ثبت دائمی اندازه‌گیری برای مصرف واقعی انبار، با نمایش بهای تاریخی قهوه.

[کتابخانه دستورهای دم‌آوری](docs/RECIPE-LIBRARY.md): ساخت دستور ثابت از جلسه واقعی، جست‌وجوی عنوان و بارگذاری اهداف با تفکیک TDS مرجع از اندازه‌گیری جدید.
