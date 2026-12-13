#!/usr/bin/env python3
"""Build a split-root development preview; no live settings or databases."""
from pathlib import Path
import shutil
import sys
import tempfile
import zipfile

ROOT = Path(__file__).resolve().parents[2]
APP = ROOT / "server/laravel"
ENTRY = """<?php
define('LARAVEL_START', microtime(true));
$base = dirname(__DIR__).'/danehnegar-private/server/laravel';
require_once dirname($base).'/src/EditionPolicy.php';
\\DanehNegar\\Domain\\EditionPolicy::enforce($_SERVER,$base);
// Hold a shared lock for the entire dynamic request. The operator uses an exclusive lock.
$mask = umask(0077);
try { $gate = @fopen($base.'/runtime.lock', 'c'); } finally { umask($mask); }
if (!$gate || !flock($gate, LOCK_SH | LOCK_NB) || is_file($base.'/maintenance.flag') || is_file($base.'/install.pending') || !is_file($base.'/.env')) {
    http_response_code(503); header('Cache-Control: no-store');
    exit('DanehNegar is not ready. See the private installation guide.');
}
if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}
require $base.'/vendor/autoload.php';
$app = require_once $base.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->handleRequest(Illuminate\\Http\\Request::capture());
"""

def copy_dir(src, dst):
    if not src.is_dir():
        raise RuntimeError(f"Required directory missing: {src}")
    if any(p.is_symlink() for p in src.rglob("*")):
        raise RuntimeError(f"Unexpected symlink: {src}")
    shutil.copytree(src, dst, ignore=shutil.ignore_patterns(".git", ".env", "node_modules", "*.sqlite", "*.sqlite-wal", "*.sqlite-shm"))

def build(output):
    if not (APP / "vendor/autoload.php").is_file() or not (APP / "public/build/manifest.json").is_file():
        raise RuntimeError("Run Composer install and Vite build first")
    with tempfile.TemporaryDirectory(prefix="dn-package-") as tmp:
        stage = Path(tmp)
        private = stage / "danehnegar-private/server"
        app = private / "laravel"
        app.mkdir(parents=True)
        for folder in ("app", "config", "routes", "resources/views", "database/migrations", "vendor"):
            copy_dir(APP / folder, app / folder)
        for name in ("artisan", "composer.json", "composer.lock", ".env.example"):
            src = APP / name
            if not src.is_file():
                raise RuntimeError(f"Required file missing: {src}")
            shutil.copy2(src, app / name)
        (app / "bootstrap").mkdir()
        for name in ("app.php", "providers.php"):
            shutil.copy2(APP / "bootstrap" / name, app / "bootstrap" / name)
        for name in ("bootstrap/cache", "storage/app/private", "storage/app/public", "storage/framework/cache/data", "storage/framework/sessions", "storage/framework/views", "storage/logs"):
            (app / name).mkdir(parents=True, exist_ok=True)
        copy_dir(ROOT / "server/src", private / "src")
        copy_dir(ROOT / "server/database", private / "database")
        public = stage / "public_html"
        public.mkdir()
        for folder in ("assets", "build"):
            copy_dir(APP / "public" / folder, public / folder)
        shutil.copy2(APP / "public/.htaccess", public / ".htaccess")
        (public / "index.php").write_text(ENTRY, encoding="utf-8")
        shutil.copy2(ROOT / "server/deploy/install.php", public / "install.php")
        shutil.copy2(ROOT / "server/deploy/Installer.php", app / "Installer.php")
        shutil.copy2(ROOT / "server/deploy/operator.php", public / "operator.php")
        shutil.copy2(ROOT / "server/deploy/Operator.php", app / "Operator.php")
        (app / "operator-backups").mkdir(mode=0o700)
        (app / "operator-updates").mkdir(mode=0o700)
        import os
        import re
        import json
        revision = os.environ.get("GITHUB_SHA", "local")
        if not re.fullmatch(r"[a-f0-9]{40}|local", revision):
            raise RuntimeError("Invalid build revision")
        (app / "build-info.json").write_text(json.dumps({"revision": revision, "channel": "preview"}), encoding="utf-8")
        shutil.copy2(ROOT / "LICENSE", app / "LICENSE")
        shutil.copy2(ROOT / "docs/CPANEL-PREVIEW.md", stage / "README-CPANEL.md")
        output.parent.mkdir(parents=True, exist_ok=True)
        with zipfile.ZipFile(output, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=6) as archive:
            for path in sorted(stage.rglob("*")):
                archive.write(path, path.relative_to(stage).as_posix())
    print(f"Preview archive: {output}")

if __name__ == "__main__":
    if len(sys.argv) != 2:
        raise SystemExit("Usage: package.py OUTPUT.zip")
    build(Path(sys.argv[1]).resolve())
