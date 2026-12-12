from playwright.sync_api import sync_playwright,expect
BASE='http://127.0.0.1:8090'
with sync_playwright() as p:
    browser=p.chromium.launch()
    page=browser.new_page(viewport={'width':390,'height':844})
    errors=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.goto(BASE+'/login')
    page.locator('[name=email]').fill('other@example.test')
    page.locator('[name=password]').fill('only-for-ci-password')
    page.get_by_role('button',name='ورود',exact=True).click()
    expect(page.get_by_role('heading',name='نمای کلی انبار')).to_be_visible()
    page.get_by_role('link',name='استودیو دم‌آوری').click()
    expect(page.get_by_role('heading',name='استودیو دم‌آوری')).to_be_visible()
    page.get_by_role('button',name='بارگذاری نمونه آموزشی').click()
    expect(page.get_by_test_id('ey')).to_have_text('۲۰٪')
    page.get_by_label('TDS (درصد، اختیاری)').fill('۱۱')
    expect(page.get_by_test_id('ey')).to_have_text('۲۲٪')
    page.get_by_label('TDS (درصد، اختیاری)').fill('')
    expect(page.get_by_test_id('ey')).to_have_text('—')
    page.get_by_label('دوز خشک (گرم)').fill('۰')
    expect(page.get_by_role('alert')).to_be_visible()
    # Use the independent owner of organization b, with a known test lot and cost.
    csrf=page.request.get(BASE+'/session').json()['csrf_token']
    headers={'Accept':'application/json','X-CSRF-TOKEN':csrf}
    path=BASE+'/api/v1/workspaces/b/main'
    receipt={'operation_id':'brew-receipt','action':'receive','payload':{'name':'Brew test coffee','kind':'roasted','quantity_mg':100000,'value_rial':1000000}}
    assert page.request.post(path+'/operations',data=receipt,headers=headers).status==200
    consumption={'operation_id':'brew-measurement','action':'brew','payload':{'lot':'brew-receipt','quantity_mg':18000}}
    assert page.request.post(path+'/operations',data=consumption,headers=headers).status==200
    before=page.request.get(path+'/lots',headers=headers).json()
    page.get_by_label('فضای کار').select_option(label='b / main')
    page.get_by_label('مصرف ثبت‌شده').select_option(value='brew-measurement')
    expect(page.get_by_label('دوز خشک (گرم)')).to_have_value('18')
    expect(page.get_by_test_id('coffee-cost')).to_have_text('۱۸٬۰۰۰ تومان')
    page.get_by_label('وزن نوشیدنی (گرم)').fill('۳۶')
    page.get_by_label('TDS (درصد، اختیاری)').fill('۱۰')
    page.get_by_label('زمان کل (ثانیه، اختیاری)').fill('۳۰')
    page.get_by_label('دمای آب (°C، اختیاری)').fill('۹۳')
    page.get_by_label('یادداشت دم‌آوری').fill('آزمون ثبت')
    url=path+'/brew-sessions/brew-measurement'
    valid={'method':'espresso','water_mg':None,'beverage_mg':36000,'tds_bp':1000,'seconds':30,'temperature_centi':9300,'notes':'آزمون ثبت'}
    assert page.request.post(url,data=valid,headers={'Accept':'application/json'}).status==419
    assert page.request.post(url,data={**valid,'dose_mg':1},headers=headers).status==422
    assert page.request.post(url,data={**valid,'coffee_cost_rial':0},headers=headers).status==422
    assert page.request.post(url,data={**valid,'tds_bp':10001},headers=headers).status==422
    assert page.request.get(url,headers=headers).json()['session'] is None
    assert page.request.get(path+'/lots',headers=headers).json()==before
    page.get_by_role('button',name='ثبت جلسه دم‌آوری').click()
    expect(page.get_by_role('status')).to_have_text('جلسه دم‌آوری ثبت شد.')
    url=path+'/brew-sessions/brew-measurement'
    d=page.request.get(url,headers=headers).json()
    assert d['session']['metrics']['extraction_yield']==20
    assert d['operation']['coffee_cost_rial']==180000
    payload=d['session']['measurements']
    assert page.request.post(url,data=payload,headers=headers).status==200
    payload['notes']='different'
    assert page.request.post(url,data=payload,headers=headers).status==409
    assert page.request.get(path+'/lots',headers=headers).json()==before
    assert page.request.get(BASE+'/api/v1/workspaces/a/main/brew-sessions',headers=headers).status==403
    assert page.request.get(path+'/brew-sessions/brew-receipt',headers=headers).status==404
    page.reload()
    page.get_by_label('فضای کار').select_option(label='b / main')
    page.get_by_label('مصرف ثبت‌شده').select_option(value='brew-measurement')
    expect(page.get_by_role('status')).to_have_text('جلسه ثبت‌شده بازیابی شد.')
    expect(page.get_by_test_id('ey')).to_have_text('۲۰٪')
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert not errors,errors
    browser.close()
print('PASS Brew Studio browser: ratios, TDS, validation and mobile')
