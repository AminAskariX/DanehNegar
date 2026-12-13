#!/usr/bin/env python3
"""Exercise the actual packaged installer with a disposable MariaDB database."""
import http.cookiejar
import os
from pathlib import Path
import re
import secrets
import subprocess
import sys
import urllib.parse
import urllib.request
import urllib.error
import json

base = Path(sys.argv[1]) / "danehnegar-private/server/laravel"
url = "http://127.0.0.1:8098"
cookie = http.cookiejar.CookieJar()
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cookie))

def request(path, data=None, headers=None):
    req = urllib.request.Request(url + path, data=data, headers=headers or {})
    try:
        with client.open(req, timeout=90) as r:
            return r.status, r.read().decode()
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode()

def post(data):
    return request("/install.php", urllib.parse.urlencode(data).encode(), {"Content-Type":"application/x-www-form-urlencoded"})

def db(sql):
    subprocess.run(["php","-r",r'$p=new PDO("mysql:host=127.0.0.1;port=".getenv("DN_TEST_PORT").";dbname=dn_install;charset=utf8mb4","dn_install",getenv("DN_TEST_DB_PASSWORD"),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$p->exec($argv[1]);',sql],check=True)

assert request("/")[0] == 503
for path in ("/","/install.php","/operator.php"):
    assert request(path,headers={"Host":"coffee.example"})[0]==403
    assert request(path,headers={"X-Forwarded-For":"127.0.0.1"})[0]==403
assert request("/install.php")[0] == 404
token = secrets.token_hex(32)
token_path = base / "install.token"
token_path.write_text(token)
token_path.chmod(0o600)
code, html = request("/install.php")
assert code == 200 and "راه‌اندازی دانه‌نگار" in html
csrf = re.search(r'name="csrf" value="([a-f0-9]{64})"', html).group(1)
owner_password = "Owner-only-ci-123456!"
data = dict(csrf=csrf,token=token,host="127.0.0.1",port=os.environ["DN_TEST_PORT"],database="dn_install",db_user="dn_install",db_password=os.environ["DN_TEST_DB_PASSWORD"],app_url=url,organization="کافه آزمون",name="مالک آزمون",email="owner@example.test",password=owner_password,confirm=owner_password)
assert post({**data,"csrf":"bad"})[0] == 403
assert post({**data,"token":"bad"})[0] == 403
assert post({**data,"confirm":"wrong"})[0] == 422
assert not (base / ".env").exists()
db("CREATE TABLE preexisting(id INT PRIMARY KEY)")
code,body = post(data)
assert code == 422 and data["db_password"] not in body
assert not (base / "install.pending").exists()
db("DROP TABLE preexisting")
code,body = post(data)
if '--failure' in sys.argv:
    assert code == 503 and 'نصب قفل شد' in body, (code,body[:300])
    assert (base / 'install.pending').exists()
    assert not (base / 'install.complete').exists()
    assert request('/')[0] == 503
    assert request('/install.php')[0] == 404
    assert post(data)[0] == 404
    print('PASS failure state: app closed and repeat install denied')
    sys.exit(0)
assert code == 200 and "نصب با موفقیت انجام شد" in body, (code,body[:300])
assert not token_path.exists()
assert not (base / "install.pending").exists()
assert (base / "install.complete").exists()
assert ((base / ".env").stat().st_mode & 0o077)==0
assert owner_password not in (base / ".env").read_text()
assert request("/install.php")[0] == 404
assert post(data)[0] == 404
assert request("/")[0] == 200
code,s = request("/session",headers={"Accept":"application/json"})
assert code==200
csrf=json.loads(s)["csrf_token"]
code,s=request("/login",json.dumps({"email":"owner@example.test","password":owner_password}).encode(),{"Content-Type":"application/json","Accept":"application/json","X-CSRF-TOKEN":csrf})
assert code==200,(code,s[:300])
code,s=request("/api/v1/workspaces",headers={"Accept":"application/json"})
assert code==200
w=json.loads(s)["workspaces"]
assert len(w)==1 and w[0]["role"]=="owner" and w[0]["organization_name"]=="کافه آزمون"
assert request("/.env")[0] in (403,404)
print("PASS packaged installer: disabled, CSRF, token, nonempty database, setup, owner login, reinstall lock")


# Server operator authorization is independent from the logged-in owner.
import fcntl
assert request("/operator.php")[0] == 404
op_token=secrets.token_hex(32)
op_path=base/"operator.token"
op_path.write_text(op_token)
op_path.chmod(0o600)
code,html=request("/operator.php")
assert code==200 and "مدیریت زیرساخت" in html
assert "پشتیبان‌های اخیر" not in html
op_csrf=re.search(r'name="csrf" value="([a-f0-9]{64})"',html).group(1)
def operator(action,**args):
    fields=dict(csrf=op_csrf,token=op_token,action=action)
    fields.update(args)
    return request("/operator.php",urllib.parse.urlencode(fields).encode(),{"Content-Type":"application/x-www-form-urlencoded"})
assert operator("view",token="bad")[0]==403
assert operator("maintenance-on",csrf="bad")[0]==403
assert operator("restore")[0]==422
assert operator("view")[0]==200
# An in-flight request holds a shared lock; changes cannot race it.
with (base/"runtime.lock").open("a") as lock:
    fcntl.flock(lock,fcntl.LOCK_SH|fcntl.LOCK_NB)
    assert operator("maintenance-on")[0]==409
    assert not (base/"maintenance.flag").exists()
assert operator("maintenance-on")[0]==200
assert request("/")[0]==503
assert request("/api/v1/workspaces",headers={"Accept":"application/json"})[0]==503
assert operator("backup",key="bad")[0]==422
key=secrets.token_hex(32)
code,html=operator("backup",key=key)
assert code==200 and "پشتیبان رمزنگاری‌شده ایجاد شد" in html,(code,html[:400])
assert key not in html and op_token not in html
name=re.search(r'value="(dn-[0-9]{8}-[0-9]{6}-[a-f0-9]{16}\.dnb)"',html).group(1)
path=base/"operator-backups"/name
assert path.is_file() and (path.stat().st_mode & 0o077)==0
assert operator("inspect",file=name,key=secrets.token_hex(32))[0]==422
code,html=operator("inspect",file=name,key=key)
assert code==200 and "اصالت فایل تأیید شد" in html and "23 جدول" in html
assert operator("download",file="../.env")[0]==422
fields=urllib.parse.urlencode(dict(csrf=op_csrf,token=op_token,action="download",file=name)).encode()
with client.open(urllib.request.Request(url+"/operator.php",data=fields),timeout=90) as r:
    assert r.status==200 and r.headers["Content-Type"]=="application/octet-stream"
    assert r.headers["Content-Disposition"]=='attachment; filename="'+name+'"'
    blob=r.read()
assert blob==path.read_bytes() and blob.startswith(b"DNBACKUP1\n")
assert b"owner@example.test" not in blob
assert operator("maintenance-off")[0]==200
assert request("/")[0]==200
assert request("/api/v1/workspaces",headers={"Accept":"application/json"})[0]==200
# Verify a signed staged candidate through the actual operator endpoint.
import zipfile
stage=base/"operator-updates"
revision=json.loads((base/"build-info.json").read_text())["revision"]
target="b"*40 if revision!="b"*40 else "c"*40
prefix="danehnegar-private/server/laravel/"
with zipfile.ZipFile(stage/"package.zip","w") as z:
    for n,v in {"public_html/index.php":"fixture","public_html/build/manifest.json":"{}",prefix+"vendor/autoload.php":"fixture",prefix+"build-info.json":json.dumps({"revision":target,"channel":"preview"})}.items():
        z.writestr(n,v)
    for migration in sorted((base/"database/migrations").glob("*.php")):
        z.write(migration,prefix+"database/migrations/"+migration.name)
    z.writestr(prefix+"database/migrations/2026_12_14_000000_future_fixture.php","<?php // fixture only, never executed")
(stage/"package.zip").chmod(0o600)
secret=stage/"fixture-secret"
pub=base/"release-public.key"
signer=Path(__file__).with_name("sign_release.php")
subprocess.run(["php",str(signer),"keygen",str(secret),str(pub)],check=True)
subprocess.run(["php",str(signer),"sign",str(stage),str(secret),str(pub),revision],check=True)
secret.unlink()
assert operator("verify-release",token="bad")[0]==403
code,html=operator("verify-release")
assert code==200 and "امضا، نسخه مبدأ و اثرانگشت بسته تأیید شد" in html and target in html,(code,html[:400])
assert json.loads((base/"build-info.json").read_text())["revision"]==revision
assert operator("stage-release",key=key,confirm="STAGE")[0]==409
assert operator("maintenance-on")[0]==200
assert operator("stage-release",key=key,confirm="wrong")[0]==422
env_before=(base/".env").read_bytes()
code,html=operator("stage-release",key=key,confirm="STAGE")
assert code==200 and "نسخه در محیط خصوصی آماده شد" in html,(code,html[:400])
candidate=stage/"candidate"
receipt=json.loads((candidate/"receipt.json").read_text())
assert receipt["state"]=="staged-not-active" and receipt["to_revision"]==target
assert receipt["migration_plan"]["new_migrations"]==["2026_12_14_000000_future_fixture.php"]
assert receipt["migration_plan"]["requires_rehearsal"] is True
assert (candidate/"tree/public_html/index.php").read_text()=="fixture"
assert not (candidate/"tree"/prefix/".env").exists()
assert (base/".env").read_bytes()==env_before
assert json.loads((base/"build-info.json").read_text())["revision"]==revision
assert (base/"operator-backups"/receipt["backup"]["file"]).is_file()
assert operator("check-candidate",key=secrets.token_hex(32))[0]==422
code,html=operator("check-candidate",key=key)
assert code==200 and "فایل‌های آماده‌شده و اصالت پشتیبان دوباره تأیید شدند" in html
extracted=candidate/"tree/public_html/index.php"
extracted.write_text("changed")
assert operator("check-candidate",key=key)[0]==422
extracted.write_text("fixture")
extra=candidate/"tree/public_html/extra.php"
extra.write_text("fixture");extra.chmod(0o600)
assert operator("check-candidate",key=key)[0]==422
extra.unlink()
assert operator("check-candidate",key=key)[0]==200
assert operator("stage-release",key=key,confirm="STAGE")[0]==422
assert request("/")[0]==503
assert operator("maintenance-off")[0]==200
with (stage/"package.zip").open("ab") as f:f.write(b"x")
assert operator("verify-release")[0]==422
assert request("/")[0]==200
op_path.unlink()
assert request("/operator.php")[0]==404
assert operator("view")[0]==404
print("PASS operator separation, CSRF, maintenance gate, encrypted backup, inspect, download, revocation")
