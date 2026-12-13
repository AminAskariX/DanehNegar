"""Run the two actual package trees through a loopback-only CI router."""
import hashlib
import http.cookiejar
import json
import os
from pathlib import Path
import shutil
import socket
import subprocess
import time
import urllib.request
import urllib.error

def run_switch_http(deploy, baseline, candidate, source, root, env, apache_image=None):
    store=root/"http-store";store.mkdir(mode=0o700)
    releases=store/"releases";releases.mkdir(mode=0o700)
    shared=store/"shared";shared.mkdir(mode=0o700)
    for rev,tree in (("a"*40,baseline),("b"*40,candidate)):
        r=releases/rev;r.mkdir(mode=0o700)
        shutil.copytree(tree,r/"tree")
        info=r/"build-info.json"
        info.write_text(json.dumps({"revision":rev}));info.chmod(0o600)
    db=shared/"copy.sqlite";shutil.copy2(source,db)
    for name in ("app/private","app/public","framework/cache/data","framework/sessions","framework/views","logs"):
        (shared/"storage"/name).mkdir(parents=True,exist_ok=True)
    env={**env,"DN_SWITCH_HTTP_TEST":"1","DN_SWITCH_STORE":str(store),"DB_DATABASE":str(db),"SESSION_DRIVER":"file","CACHE_STORE":"file"}
    router=deploy/"switch_http_fixture.php"
    def command(action):
        subprocess.run(["php",str(router),action],env=env,check=True,timeout=60)
    command("init")
    # Empty public directory; the fixture router decides every request.
    public=root/"empty-public";public.mkdir()
    with socket.socket() as sock:
        sock.bind(("127.0.0.1",0));port=sock.getsockname()[1]
    url=f"http://127.0.0.1:{port}";env["APP_URL"]=url
    client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def request(path,data=None,headers=None):
        req=urllib.request.Request(url+path,data=data,headers=headers or {})
        try:
            with client.open(req,timeout=20) as r:return r.status,r.read(),r.headers
        except urllib.error.HTTPError as e:return e.code,e.read(),e.headers
    before=hashlib.sha256(source.read_bytes()).hexdigest()
    container=None
    if apache_image:
        private=root/"gateway-private";private.mkdir(mode=0o700)
        for name in ("InstanceBackup","ReleaseSwitch","ReleaseAssets","ReleaseRuntime","EditionPolicy","ReleaseGateway"):
            shutil.copy2(deploy.parent/"src"/(name+".php"),private/(name+".php"))
        shutil.copy2(deploy/"apache-preview/index.php",public/"index.php")
        shutil.copy2(deploy/"apache-preview/.htaccess",public/".htaccess")
        conf=root/"apache-site.conf"
        conf.write_text(f'<VirtualHost 127.0.0.1:{port}>\nDocumentRoot "{public}"\n<Directory "{public}">\nOptions FollowSymLinks\nAllowOverride All\nRequire all granted\n</Directory>\n</VirtualHost>\n')
        ports=root/"apache-ports.conf";ports.write_text(f"Listen 127.0.0.1:{port}\n")
        container="dn-switch-"+str(port)
        commandline=["docker","run","--rm","--name",container,"--network","host","-v",f"{ports}:/etc/apache2/ports.conf:ro","-v",f"{root}:{root}","-v",f"{conf}:/etc/apache2/sites-enabled/000-default.conf:ro"]
        # The same absolute DB path is mounted in the disposable container.
        for k,v in env.items():
            if k not in ("PATH","HOME","TMPDIR"):commandline.extend(["-e",k+"="+v])
        commandline.extend([apache_image])
    else:
        commandline=["php","-S",f"127.0.0.1:{port}","-t",str(public),str(router)]
    with (root/"switch-http.log").open("wb") as log:
        proc=subprocess.Popen(commandline,env=os.environ.copy() if apache_image else env,stdout=log,stderr=log)
        playwright=None;browser=None;page=None;errors=[];asset_errors=[]
        try:
            for _ in range(100):
                try:
                    if request("/up")[0]==200:break
                except (OSError,urllib.error.URLError):pass
                time.sleep(.2)
            else:raise AssertionError("Fixture server did not start")
            code,_,head=request("/")
            assert code==200 and head["X-DN-Fixture-Revision"]=="a"*40
            code,body,_=request("/session",headers={"Accept":"application/json"})
            assert code==200
            csrf=json.loads(body)["csrf_token"]
            code,_,_=request("/login",json.dumps({"email":"other@example.test","password":"only-for-ci-password"}).encode(),{"Content-Type":"application/json","Accept":"application/json","X-CSRF-TOKEN":csrf})
            assert code==200
            code,body,_=request("/api/v1/workspaces",headers={"Accept":"application/json"})
            assert code==200
            old=json.loads(body)
            rev_a="/_dn_assets/"+"a"*40
            rev_b="/_dn_assets/"+"b"*40
            code,html,_=request("/dashboard");assert code==200 and (rev_a+"/assets/design.css").encode() in html and (rev_a+"/build/assets/").encode() in html
            code,assets,asset_headers=request("/assets/design.css");assert code==200 and asset_headers["Cache-Control"]=="no-store" and asset_headers["X-Content-Type-Options"]=="nosniff"
            for path in ("/build/manifest.json","/assets/.env","/assets/%2e%2e/index.php","/assets/%64esign.css","/assets/missing.css","/build/assets/../../index.php"):
                assert request(path)[0]==404,path
            for path in ("/","/up","/assets/design.css",rev_a+"/assets/design.css"):
                assert request(path,headers={"Host":"coffee.example"})[0]==403
                assert request(path,headers={"X-Forwarded-For":"127.0.0.1"})[0]==403
            assert request(rev_b+"/assets/design.css")[0]==404
            assert request(rev_a+"/assets/design.css")[1]==assets
            if apache_image:
                from playwright.sync_api import sync_playwright,expect
                playwright=sync_playwright().start()
                browser=playwright.chromium.launch()
                page=browser.new_page(viewport={"width":390,"height":844})
                page.on("pageerror",lambda e:errors.append(str(e)))
                page.on("response",lambda r:asset_errors.append((r.status,r.url)) if "/_dn_assets/" in r.url and r.status>=400 else None)
                page.goto(url+"/login")
                page.locator("[name=email]").fill("stock_audit@example.test")
                page.locator("[name=password]").fill("only-for-ci-password")
                page.get_by_role("button",name="ورود",exact=True).click()
                expect(page.get_by_role("heading",name="نمای کلی انبار")).to_be_visible()
                page.goto(url+"/dashboard")
                expect(page.get_by_role("heading",name="داشبورد مرکزی")).to_be_visible()
                expect(page.get_by_test_id("dashboard-value")).not_to_have_text("—")
                expect(page.locator("link[rel=stylesheet][href*='"+rev_a+"/assets/design.css']")).to_have_count(1)
                page.get_by_label("تم نمایش").select_option("dark")
                expect(page.locator("html")).to_have_attribute("data-theme","dark")
                old_value=page.get_by_test_id("dashboard-value").inner_text()
            command("begin")
            assert request(rev_a+"/assets/design.css")[0]==503
            assert request("/")[0]==503 and request("/assets/design.css")[0]==503
            command("abort")
            assert request("/")[2]["X-DN-Fixture-Revision"]=="a"*40
            command("begin");command("probe")
            assert request("/up")[0]==503
            command("activate")
            code,body,head=request("/api/v1/workspaces",headers={"Accept":"application/json"})
            assert code==200 and head["X-DN-Fixture-Revision"]=="b"*40 and json.loads(body)==old
            code,newassets,head=request("/assets/design.css")
            assert code==200 and newassets==assets+b"\n/* release-b-fixture */\n" and head["X-DN-Fixture-Revision"]=="b"*40
            assert request(rev_a+"/assets/design.css")[1]==assets
            assert request(rev_b+"/assets/design.css")[1]==newassets
            code,html,_=request("/dashboard");assert code==200 and (rev_b+"/assets/design.css").encode() in html and (rev_b+"/build/assets/").encode() in html
            for path in (rev_a+"/build/manifest.json",rev_a+"/assets/%2e%2e/index.php","/_dn_assets/"+"c"*40+"/assets/design.css",rev_a+"/login"):
                assert request(path)[0]==404,path
            assert request("/up")[0]==200
            if page is not None:
                # The existing page keeps its old static URLs and its session.
                assert page.evaluate("(u)=>fetch(u,{cache:'no-store'}).then(r=>r.status)",rev_a+"/assets/design.css")==200
                page.get_by_role("button",name="به‌روزرسانی داشبورد").click()
                expect(page.get_by_test_id("dashboard-value")).to_have_text(old_value)
                page.reload()
                expect(page.get_by_role("heading",name="داشبورد مرکزی")).to_be_visible()
                expect(page.get_by_test_id("dashboard-value")).to_have_text(old_value)
                expect(page.locator("html")).to_have_attribute("data-theme","dark")
                expect(page.locator("link[rel=stylesheet][href*='"+rev_b+"/assets/design.css']")).to_have_count(1)
                assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
                assert not errors,errors
                assert not asset_errors,asset_errors
                print("PASS Apache Chromium: Vue boot, retained session, data, theme and versioned assets")
            assert request("/.env")[0] in (403,404)
            if apache_image:
                for path in ("/gateway-private/ReleaseGateway.php","/http-store/state.json","/operator.php","/.htaccess"):
                    assert request(path)[0] in (403,404),path
            assert hashlib.sha256(source.read_bytes()).hexdigest()==before
            print("PASS "+("Apache" if apache_image else "PHP loopback")+" release switch, maintenance, abort, shared session and database")
        except Exception:
            log.flush()
            print((root/"switch-http.log").read_text(errors="replace")[-5000:])
            raise
        finally:
            if browser:browser.close()
            if playwright:playwright.stop()
            if container:
                subprocess.run(["docker","stop","-t","2",container],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL,timeout=20)
            if proc.poll() is None:proc.terminate()
            proc.wait(timeout=20)
