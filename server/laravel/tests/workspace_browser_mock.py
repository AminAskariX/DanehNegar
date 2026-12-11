"""UI smoke using a mocked API; not an end-to-end Laravel test."""
from pathlib import Path
from playwright.sync_api import sync_playwright, expect
import json
base=Path(__file__).resolve().parent.parent
html=(base/'resources/views/workspace.blade.php').read_text()
for before,after in {
 "{{ asset('assets/workspace.css') }}":"/assets/workspace.css",
 "{{ asset('assets/workspace.mjs') }}":"/assets/workspace.mjs",
 "{{ url('/api/v1/workspaces') }}":"/api/v1/workspaces",
 "{{ csrf_token() }}":"test-token",
 "{{ route('home') }}":"/",
 "{{ route('logout') }}":"/logout",
 "{{ auth()->user()->name }}":"Test owner",
 "@csrf":""
}.items():html=html.replace(before,after)
lots=[]; calls=[]
workspaces=[{'organization_id':'a','branch_id':'main','role':'owner'},{'organization_id':'a','branch_id':'west','role':'viewer'}]
with sync_playwright() as p:
    browser=p.chromium.launch()
    page=browser.new_page(viewport={'width':1280,'height':900}); errors=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    def route(r):
        path=r.request.url.split('https://dn.test',1)[-1]
        def reply(data,status=200):r.fulfill(status=status,content_type='application/json',body=json.dumps(data))
        if path=='/workspace':r.fulfill(content_type='text/html',body=html)
        elif path=='/assets/workspace.css':r.fulfill(content_type='text/css',body=(base/'public/assets/workspace.css').read_text())
        elif path=='/assets/workspace.mjs':r.fulfill(content_type='text/javascript',body=(base/'public/assets/workspace.mjs').read_text())
        elif path=='/api/v1/workspaces':reply({'workspaces':workspaces})
        elif path.endswith('/lots'):reply({'lots':lots if '/main/' in path else []})
        elif path.endswith('/operations'):
            assert r.request.headers['x-csrf-token']=='test-token'
            data=r.request.post_data_json;calls.append(data)
            if len(calls)==1:
                reply({'message':'خطای موقت'},503);return
            assert calls[0]==data
            payload=data['payload'];lots.append({'id':data['operation_id'],**payload})
            reply({'result':{'lot':data['operation_id']}})
        else:r.fulfill(status=404,body='not found')
    page.route('https://dn.test/**',route);page.goto('https://dn.test/workspace')
    expect(page.get_by_role('heading',name='نمای کلی انبار')).to_be_visible()
    page.get_by_role('button',name='ورود دانه',exact=True).click()
    page.locator('[name=name]').fill('<img src=x onerror=alert(1)>')
    page.locator('[name=weight]').fill('۱۸٫۵');page.locator('[name=cost]').fill('۲۰۰۰')
    page.get_by_role('button',name='ثبت ورود دانه').click()
    expect(page.get_by_role('button',name='ارسال مجدد همان عملیات')).to_be_enabled()
    expect(page.locator('#dn-workspaces button').nth(1)).to_be_disabled()
    expect(page.locator('.logout')).to_be_disabled()
    page.get_by_role('button',name='ارسال مجدد همان عملیات').click()
    expect(page.locator('td').first).to_have_text('<img src=x onerror=alert(1)>')
    assert len(calls)==2 and calls[0]['payload']['quantity_mg']==18500
    assert not page.locator('td img').count()
    page.locator('#dn-workspaces button').nth(1).click()
    expect(page.get_by_text('دسترسی این فضا فقط مشاهده است.')).to_be_visible()
    expect(page.locator('.actions button')).to_have_count(0)
    page.set_viewport_size({'width':390,'height':844});assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert not errors,errors
    browser.close()
print('PASS mocked workspace browser: submit/retry, safe text, role and mobile width')
