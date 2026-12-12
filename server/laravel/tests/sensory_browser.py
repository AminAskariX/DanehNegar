from playwright.sync_api import sync_playwright,expect
BASE='http://127.0.0.1:8090'
def login(page,user):
    page.goto(BASE+'/login')
    page.locator('[name=email]').fill(user+'@example.test')
    page.locator('[name=password]').fill('only-for-ci-password')
    page.get_by_role('button',name='ورود',exact=True).click()
    expect(page.get_by_role('heading',name='نمای کلی انبار')).to_be_visible()
with sync_playwright() as p:
    browser=p.chromium.launch()
    page=browser.new_page(viewport={'width':390,'height':844})
    errors=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    login(page,'sensory')
    page.get_by_role('link',name='آزمایشگاه ارزیابی حسی').click()
    expect(page.get_by_role('heading',name='آزمایشگاه ارزیابی حسی')).to_be_visible()
    page.get_by_label('فضای کار').select_option(label='رستری دانه‌نگار / main')
    page.get_by_label('بچ ارزیابی').select_option(label='E2E roast')
    batch=page.get_by_label('بچ ارزیابی').input_value()
    path=BASE+'/api/v1/workspaces/a/main'
    before=page.request.get(path+'/lots').json()
    page.get_by_label('کد نمونه').fill('A12')
    for axis in ['رایحه','اسیدیته','شیرینی','تلخی','بادی','پس‌مزه']:
        page.get_by_label(axis,exact=True).select_option(label='۳')
    page.get_by_label('توصیف‌های طعمی (با ویرگول جدا کنید)').fill('مرکبات، شکلات')
    page.get_by_role('button',name='ثبت ارزیابی حسی').click()
    expect(page.get_by_role('status')).to_have_text('ارزیابی حسی ثبت شد.')
    expect(page.get_by_role('img',name='نمودار راداری شدت حسی')).to_be_visible()
    expect(page.get_by_test_id('first-record')).to_contain_text('A12')
    url=path+'/sensory-assessments'
    row=page.request.get(url).json()['assessments'][0]
    csrf=page.request.get(BASE+'/session').json()['csrf_token']
    headers={'Accept':'application/json','X-CSRF-TOKEN':csrf}
    data={'assessment_id':row['id'],'assessment':row['assessment']}
    assert page.request.post(url+'/'+batch,data=data,headers=headers).status==200
    invalid={'assessment_id':'invalid','assessment':{**row['assessment'],'liking':6}}
    assert page.request.post(url+'/'+batch,data=invalid,headers=headers).status==422
    assert page.request.post(url+'/'+batch,data={**data,'assessment':{**row['assessment'],'notes':'changed'}},headers=headers).status==409
    assert page.request.post(url+'/'+batch,data=data,headers={'Accept':'application/json'}).status==419
    assert page.request.get(BASE+'/api/v1/workspaces/b/main/sensory-assessments',headers=headers).status==403
    next_data={'assessment_id':'sensory-second','assessment':{**row['assessment'],'sample_code':'B12','intensity':{**row['assessment']['intensity'],'aroma':4}}}
    assert page.request.post(url+'/'+batch,data=next_data,headers=headers).status==200
    assert page.request.get(path+'/lots').json()==before
    page.reload()
    page.get_by_label('فضای کار').select_option(label='رستری دانه‌نگار / main')
    page.get_by_label('ارزیابی اول').select_option(value='sensory-second')
    page.get_by_label('ارزیابی مرجع').select_option(value=row['id'])
    expect(page.locator('.radar-b')).to_be_visible()
    page.get_by_label('بچ ارزیابی').select_option(value=batch)
    page.get_by_label('فقط بچ انتخاب‌شده').check()
    expect(page.get_by_label('ارزیابی اول').locator('option')).to_have_count(3)
    page.get_by_label('فقط بچ انتخاب‌شده').uncheck()
    page.get_by_label('ارزیابی اول').select_option(value='sensory-second')
    page.get_by_label('ارزیابی مرجع').select_option(value=row['id'])
    expect(page.locator('.brew-results')).to_contain_text('۱')
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert not errors,errors
    v=browser.new_page()
    login(v,'sensory_view')
    token=v.request.get(BASE+'/session').json()['csrf_token']
    assert v.request.get(url).status==200
    assert v.request.post(url+'/'+batch,data=next_data,headers={'Accept':'application/json','X-CSRF-TOKEN':token}).status==403
    browser.close()
print('PASS sensory browser: creation, radar, replay, scope, viewer and unchanged inventory')
