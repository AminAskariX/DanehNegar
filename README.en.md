# DanehNegar
Persian-first independent coffee operations platform for Iranian roasteries, cafés and baristas. Development prototype: event-based inventory, roasting, blending, brewing, waste and quality records. Quantities in integer grams and money in integer toman; UTC storage, Jalali display in Asia/Tehran. Run `node --test tests/domain.test.mjs` with Node 22+. Production authentication, persistence and device integrations are not yet implemented. [Roadmap](docs/ROADMAP.md).

Designed by [Amin Askari](https://AminAskariX.ir).

**PERSIAN ROOTS. DIGITAL FUTURE.**

## Run the prototype
Start `python -m http.server 8080` at the repository root and visit `http://localhost:8080`. Data is local to the browser; export backups regularly. Run `php server/tests/run.php` with 64-bit PHP 8.4 for server-domain checks. This is not a production deployment.
