from playwright.sync_api import sync_playwright,expect
BASE='http://127.0.0.1:8090'
with sync_playwright() as p:
    browser=p.chromium.launch()
    page=browser.new_page(viewport={'width':1280,'height':900})
    errors=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.goto(BASE+'/login')
    page.locator('[name=email]').fill('owner@example.test')
    page.locator('[name=password]').fill('only-for-ci-password')
    page.get_by_role('button',name='ورود',exact=True).click()
    expect(page.get_by_role('heading',name='نمای کلی انبار')).to_be_visible()
    page.get_by_role('link',name='استودیو تحلیل رست').click()
    expect(page.get_by_role('heading',name='استودیو تحلیل رست')).to_be_visible()
    page.get_by_role('button',name='بارگذاری نمونه آموزشی').click()
    expect(page.locator('.metrics')).to_contain_text('۱۶٪')
    expect(page.locator('.metrics')).to_contain_text('۲۲٫۲۲٪')
    expect(page.get_by_role('img',name='نمودار دمای دانه و محیط')).to_be_visible()
    expect(page.get_by_role('img',name='نمودار نرخ تغییر دمای دانه')).to_be_visible()
    page.get_by_label('تخلیه (ثانیه)').fill('۰')
    expect(page.get_by_role('alert')).to_contain_text('زمان تخلیه معتبر نیست')
    page.get_by_role('button',name='بارگذاری نمونه آموزشی').click()
    # Real batch weights and profile persistence. Main contains the previous E2E roast.
    page.get_by_label('فضای کار').select_option(label='رستری دانه‌نگار / main')
    page.get_by_label('بچ رست').select_option(label='E2E roast')
    expect(page.get_by_label('وزن سبز (گرم)')).to_have_value('1000')
    expect(page.get_by_label('وزن رست (گرم)')).to_have_value('840')
    page.get_by_label('داده پروفایل').fill('seconds,bt,et\n0,100,150\n30,110,160\n60,120,170')
    page.get_by_label('زرد شدن (ثانیه)').fill('15')
    page.get_by_label('ترک اول (ثانیه)').fill('45')
    page.get_by_label('تخلیه (ثانیه)').fill('60')
    page.get_by_role('button',name='ذخیره پروفایل بچ').click()
    expect(page.get_by_role('status')).to_have_text('پروفایل بچ ثبت شد.')
    batch=page.get_by_label('بچ رست').input_value()
    url=BASE+'/api/v1/workspaces/a/main/roast-batches/'+batch+'/profile'
    d=page.request.get(url).json()
    assert d['batch']['roasted_mg']==840000 and d['profile']['metrics']['dtr']==25
    csrf=page.request.get(BASE+'/session').json()['csrf_token']
    payload={k:d['profile'][k] for k in ('samples','milestones')}
    headers={'Accept':'application/json','X-CSRF-TOKEN':csrf}
    assert page.request.post(url,data=payload,headers=headers).status==200
    payload['milestones']['firstCrack']=40
    assert page.request.post(url,data=payload,headers=headers).status==409
    assert page.request.get(BASE+'/api/v1/workspaces/b/main/roast-batches',headers=headers).status==403
    page.reload()
    page.get_by_label('فضای کار').select_option(label='رستری دانه‌نگار / main')
    page.get_by_label('بچ رست').select_option(label='E2E roast')
    expect(page.get_by_role('status')).to_have_text('پروفایل ثبت‌شده بازیابی شد.')
    expect(page.get_by_label('تخلیه (ثانیه)')).to_have_value('60')
    page.get_by_label('بچ مرجع').select_option(label='E2E roast')
    expect(page.locator('.comparison')).to_contain_text('۱۰۰٪')
    expect(page.locator('.comparison')).to_contain_text('۰')
    page.set_viewport_size({'width':390,'height':844})
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert not errors,errors
    browser.close()
print('PASS Inertia roast studio: example, curves, validation and mobile')
