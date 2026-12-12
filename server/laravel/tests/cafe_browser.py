from playwright.sync_api import sync_playwright,expect
BASE='http://127.0.0.1:8090'
with sync_playwright() as p:
    browser=p.chromium.launch()
    page=browser.new_page(viewport={'width':390,'height':844})
    errors=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.goto(BASE+'/login')
    page.locator('[name=email]').fill('cafe@example.test')
    page.locator('[name=password]').fill('only-for-ci-password')
    page.get_by_role('button',name='ورود',exact=True).click()
    expect(page.get_by_role('heading',name='نمای کلی انبار')).to_be_visible()
    base=BASE+'/api/v1/workspaces/b/main'
    token=page.request.get(BASE+'/session').json()['csrf_token']
    headers={'Accept':'application/json','X-CSRF-TOKEN':token}
    receipt={'operation_id':'cafe-coffee','action':'receive','payload':{'name':'Cafe test coffee','kind':'roasted','quantity_mg':100000,'value_rial':1000000}}
    assert page.request.post(base+'/operations',data=receipt,headers=headers).status==200
    page.get_by_role('link',name='مدیریت کافه').click()
    page.get_by_label('فضای کار').select_option(label='b / main')
    page.get_by_label('نام نوشیدنی').fill('اسپرسو کافه')
    page.get_by_label('محموله قهوه').select_option(value='cafe-coffee')
    page.get_by_label('قیمت فروش (تومان)').fill('۱۰۰۰۰۰')
    page.get_by_label('برآورد سایر هزینه‌ها (تومان/فنجان)').fill('۲۰۰۰۰')
    page.get_by_role('button',name='ثبت نوشیدنی').click()
    expect(page.get_by_role('status')).to_have_text('نوشیدنی ثبت شد.')
    endpoint=base+'/cafe'
    menu=page.request.get(endpoint).json()['menu'][0]
    page.get_by_label('نوشیدنی',exact=True).select_option(value=menu['id'])
    page.get_by_label('تعداد فنجان').fill('۲')
    page.get_by_role('button',name='ثبت فروش و کسر قهوه').click()
    expect(page.get_by_role('status')).to_have_text('فروش ثبت شد.')
    expect(page.get_by_test_id('receipt-cost')).to_have_text('هزینه قهوه: ۳۶٬۰۰۰ تومان')
    d=page.request.get(endpoint).json()['recent_sales'][0]
    assert d['revenue_rial']==2000000 and d['estimated_total_cost_rial']==760000
    assert d['estimated_contribution_rial']==1240000
    before=page.request.get(base+'/lots').json()
    stock=next(l for l in before['lots'] if l['id']=='cafe-coffee')
    assert stock['quantity_mg']==64000 and stock['value_rial']==640000
    data={'sale_id':d['id'],'menu_id':menu['id'],'cups':2}
    assert page.request.post(endpoint+'/sales',data=data,headers=headers).json()['sale']==d
    assert page.request.post(endpoint+'/sales',data={**data,'cups':3},headers=headers).status==409
    assert page.request.post(endpoint+'/sales',data={**data,'sale_id':'too-many','cups':10},headers=headers).status==409
    assert page.request.post(endpoint+'/sales',data={**data,'sale_id':'fake','price_rial':0},headers=headers).status==422
    assert page.request.post(endpoint+'/sales',data=data,headers={'Accept':'application/json'}).status==419
    assert page.request.get(BASE+'/api/v1/workspaces/a/main/cafe',headers=headers).status==403
    assert page.request.get(base+'/brew-sessions/'+d['id'],headers=headers).status==404
    assert page.request.get(base+'/lots').json()==before
    overflow={'menu_id':'overflow-menu','name':'Overflow test','lot_id':'cafe-coffee','dose_mg':1000,'price_rial':9007199254740991,'extra_rial':0}
    assert page.request.post(endpoint+'/menu',data=overflow,headers=headers).status==200
    assert page.request.post(endpoint+'/sales',data={'sale_id':'overflow-sale','menu_id':'overflow-menu','cups':2},headers=headers).status==422
    assert page.request.get(base+'/lots').json()==before
    assert page.request.get(base+'/operations/overflow-sale',headers=headers).status==404
    assert len(page.request.get(endpoint).json()['recent_sales'])==1
    movements=page.request.get(base+'/passports/cafe-coffee',headers=headers).json()['recent_consumption']
    assert len(movements)==1 and movements[0]['action']=='cafe_sale' and movements[0]['quantity_mg']==36000
    page.reload()
    page.get_by_label('فضای کار').select_option(label='b / main')
    expect(page.get_by_role('heading',name='اسپرسو کافه')).to_be_visible()
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert not errors,errors
    v=browser.new_page()
    v.goto(BASE+'/login')
    v.locator('[name=email]').fill('water@example.test')
    v.locator('[name=password]').fill('only-for-ci-password')
    v.get_by_role('button',name='ورود',exact=True).click()
    expect(v.get_by_role('heading',name='نمای کلی انبار')).to_be_visible()
    token=v.request.get(BASE+'/session').json()['csrf_token']
    vh={'Accept':'application/json','X-CSRF-TOKEN':token}
    assert v.request.get(endpoint,headers=vh).status==200
    assert v.request.post(endpoint+'/menu',data={**overflow,'menu_id':'barista-menu'},headers=vh).status==403
    assert v.request.post(endpoint+'/sales',data=data,headers=vh).status==409
    barista=v.request.post(endpoint+'/sales',data={'sale_id':'barista-sale','menu_id':menu['id'],'cups':1},headers=vh)
    assert barista.status==200 and barista.json()['sale']['coffee_cost_rial']==180000
    browser.close()
print('PASS cafe browser: menu, atomic sale, receipt, replay, stock, overflow rollback and isolation')
