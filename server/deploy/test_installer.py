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
