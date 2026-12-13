#!/usr/bin/env python3
"""Disposable CI rehearsal using a real built package and seeded business data."""
import base64
import hashlib
import json
import os
from pathlib import Path
import secrets
import sqlite3
import subprocess
import sys
import tempfile
import zipfile

ROOT=Path(__file__).resolve().parents[2]
DEPLOY=ROOT/"server/deploy"
APP=ROOT/"server/laravel"
PREFIX="danehnegar-private/server/laravel/"
MIGRATION="2026_12_14_000000_rehearsal_fixture.php"
FROM="a"*40
TO="b"*40
package=Path(sys.argv[1]).resolve()

def php(*args, cwd=ROOT, env=None, ok=True):
    r=subprocess.run(["php",*map(str,args)],cwd=cwd,env=env,stdout=subprocess.PIPE,stderr=subprocess.PIPE,timeout=240)
    assert (r.returncode==0)==ok,(r.returncode,r.stdout[-1000:],r.stderr[-1000:])
    return r

def rewrite(dest, revision, migration=None, distinct_assets=False):
    with zipfile.ZipFile(package) as src,zipfile.ZipFile(dest,"w",compression=zipfile.ZIP_DEFLATED) as out:
        for i in src.infolist():
            data=src.read(i)
            if i.filename==PREFIX+"build-info.json":
                data=json.dumps({"revision":revision,"channel":"preview"}).encode()
            if distinct_assets and i.filename=="public_html/assets/design.css":
                data+=b"\n/* release-b-fixture */\n"
            out.writestr(i,data)
        if migration is not None:
            out.writestr(PREFIX+"database/migrations/"+MIGRATION,migration)
    dest.chmod(0o600)

good="""<?php
use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;
return new class extends Migration {
    public function up():void { Schema::create('rehearsal_fixture',function(Blueprint $t){$t->string('id')->primary();}); }
    public function down():void { Schema::dropIfExists('rehearsal_fixture'); }
};
"""
bad="""<?php
use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;
return new class extends Migration {
    public function up():void { DB::table('users')->where('id','other')->update(['name'=>'changed']); }
    public function down():void {}
};
"""

bad_schema="""<?php
use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;
return new class extends Migration {
    public function up():void { DB::statement('DROP INDEX movement_lot'); }
    public function down():void {}
};
"""

with tempfile.TemporaryDirectory(prefix="dn-rehearsal-ci-") as tmp:
    root=Path(tmp)
    baseline_zip=root/"baseline.zip";rewrite(baseline_zip,FROM)
    baseline=root/"baseline";baseline.mkdir(mode=0o700)
    # This is the locally generated trusted CI package, not an uploaded archive.
    with zipfile.ZipFile(baseline_zip) as z:z.extractall(baseline)
    (baseline/PREFIX/"build-info.json").chmod(0o600)
    source=root/"source.sqlite";source.touch(mode=0o600)
    env={"PATH":os.environ["PATH"],"HOME":tmp,"APP_ENV":"testing","APP_DEBUG":"false","APP_KEY":"base64:"+base64.b64encode(secrets.token_bytes(32)).decode(),"DB_CONNECTION":"sqlite","DB_DATABASE":str(source),"DB_FOREIGN_KEYS":"true","SESSION_DRIVER":"array","CACHE_STORE":"array","QUEUE_CONNECTION":"sync","LOG_CHANNEL":"stderr","DN_HTTP_TEST":"1"}
    php("artisan","migrate","--force",cwd=APP,env=env)
    php("tests/seed_http.php",cwd=APP,env=env)
    php("tests/transfer_fixture.php",cwd=APP,env=env)
    backup=root/"snapshot.dnb";key=root/"backup.key"
    php("artisan","dn:backup-key",key,cwd=APP,env=env)
    php("artisan","dn:backup",backup,"--key-file="+str(key),cwd=APP,env=env)
    before=hashlib.sha256(source.read_bytes()).hexdigest()
    backup_hash=hashlib.sha256(backup.read_bytes()).hexdigest()
    secret=root/"signing.secret";public=root/"signing.public"
    php(DEPLOY/"sign_release.php","keygen",secret,public)
    for name,migration,ok in (("positive",good,True),("destructive",bad,False),("schema-loss",bad_schema,False),("code-only",None,True)):
        stage=root/name;stage.mkdir(mode=0o700)
        rewrite(stage/"package.zip",TO,migration,distinct_assets=(name=="code-only"))
        php(DEPLOY/"sign_release.php","sign",stage,secret,public,FROM)
        work=root/(name+"-work")
        php(DEPLOY/"rehearse_release.php","--isolated",baseline,stage,public,backup,key,work,ok=ok)
        receipt=work/"rehearsal.json"
        if ok:
            r=json.loads(receipt.read_text())
            assert r["state"]=="rehearsed-sqlite-only" and r["from_revision"]==FROM and r["to_revision"]==TO
            assert r["backup_sha256"]==backup_hash and r["new_migrations"]==([MIGRATION] if migration is not None else [])
            assert r["historical_tables"]==23 and r["historical_rows"]>20 and r["historical_schema_objects"]>23
            with sqlite3.connect(work/"rehearsal.sqlite") as db:
                if migration is not None:
                    assert db.execute("SELECT COUNT(*) FROM rehearsal_fixture").fetchone()==(0,)
                assert db.execute("SELECT name FROM users WHERE id='other'").fetchone()==("other",)
            if name=="code-only":
                # Rehearsal creates runtime files. Re-stage from the original signed ZIP for byte verification.
                import shutil
                shutil.rmtree(work/"release")
                fresh=work/"release";fresh.mkdir(mode=0o700)
                for n in ("package.zip","manifest.json","manifest.sig"):
                    shutil.copy2(stage/n,fresh/n)
                php(DEPLOY/"stage_for_switch.php",fresh,public,FROM,baseline/PREFIX/"database/migrations")
                php(DEPLOY/"switch_fixture.php",baseline,work,public,backup,key,root/"switch-store")
                from test_switch_http import run_switch_http
                run_switch_http(DEPLOY,baseline,fresh/"candidate/tree",source,root,env)
                if os.environ.get("DN_TEST_APACHE_IMAGE"):
                    apache=root/"apache-case";apache.mkdir(mode=0o700)
                    run_switch_http(DEPLOY,baseline,fresh/"candidate/tree",source,apache,env,os.environ["DN_TEST_APACHE_IMAGE"])
        else:
            assert not receipt.exists()
            # Prove the migration really ran on the disposable copy and was rejected.
            with sqlite3.connect(work/"rehearsal.sqlite") as db:
                if name=="destructive":
                    assert db.execute("SELECT name FROM users WHERE id='other'").fetchone()==("changed",)
                else:
                    assert db.execute("SELECT COUNT(*) FROM sqlite_master WHERE type='index' AND name='movement_lot'").fetchone()==(0,)
    assert hashlib.sha256(source.read_bytes()).hexdigest()==before
    assert hashlib.sha256(backup.read_bytes()).hexdigest()==backup_hash
print("PASS signed release rehearsal, append migration, historical data protection, source unchanged")
