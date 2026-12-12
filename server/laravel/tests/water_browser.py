from playwright.sync_api import sync_playwright,expect
BASE='http://127.0.0.1:8090'
with sync_playwright() as p:
    browser=p.chromium.launch()
    page=browser.new_page(viewport={'width':390,'height':844})
    errors=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.goto(BASE+'/login')
    page.locator('[name=email]').fill('water@example.test')
    page.locator('[name=password]').fill('only-for-ci-password')
    page.get_by_role('button',name='ورود',exact=True).click()
    expect(page.get_by_role('heading',name='نمای کلی انبار')).to_be_visible()
    page.get_by_role('link',name='آزمایشگاه آب').click()
    expect(page.get_by_role('heading',name='آزمایشگاه آب')).to_be_visible()
    page.get_by_label('فضای کار').select_option(label='b / main')
    page.get_by_role('button',name='بارگذاری نمونه آموزشی').click()
    expect(page.get_by_test_id('gh')).to_have_text('۱۴۹٫۳')
    expect(page.get_by_test_id('alk')).to_have_text('۵۰٫۰۴')
    page.get_by_role('button',name='ذخیره پروفایل آب').click()
    expect(page.get_by_role('status')).to_have_text('پروفایل آب ثبت شد.')
    csrf=page.request.get(BASE+'/session').json()['csrf_token']
    headers={'Accept':'application/json','X-CSRF-TOKEN':csrf}
    url=BASE+'/api/v1/workspaces/b/main/water-profiles'
    row=page.request.get(url).json()['profiles'][0]
    body={'profile_id':row['id'],'profile':row['profile']}
    assert page.request.post(url,data=body,headers=headers).status==200
    assert page.request.post(url,data={**body,'profile':{**row['profile'],'name':'changed'}},headers=headers).status==409
    assert page.request.post(url,data=body,headers={'Accept':'application/json'}).status==419
    assert page.request.get(BASE+'/api/v1/workspaces/a/main/water-profiles',headers=headers).status==403
    zero={'profile_id':'zero','profile':{'name':'آب صفر فرضی','notes':'test','concentrations':{k:0 for k in row['profile']['concentrations']}}}
    assert page.request.post(url,data=zero,headers=headers).status==200
    page.reload()
    page.get_by_label('فضای کار').select_option(label='b / main')
    page.get_by_label('منبع A').select_option(value=row['id'])
    page.get_by_label('منبع B').select_option(value='zero')
    expect(page.get_by_test_id('mix-gh')).to_have_text('۷۴٫۶۵')
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert not errors,errors
    browser.close()
print('PASS water browser: hardness, persistence, replay, scope, mixing and mobile')
