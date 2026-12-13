from playwright.sync_api import sync_playwright,expect
BASE='http://127.0.0.1:8090'
def login(page,user):
    page.goto(BASE+'/login')
    page.locator('[name=email]').fill(user+'@example.test')
    page.locator('[name=password]').fill('only-for-ci-password')
    page.get_by_role('button',name='ورود',exact=True).click()
    expect(page.get_by_role('heading',name='نمای کلی انبار')).to_be_visible()
    return {'Accept':'application/json','X-CSRF-TOKEN':page.request.get(BASE+'/session').json()['csrf_token']}
with sync_playwright() as p:
    browser=p.chromium.launch()
    page=browser.new_page(viewport={'width':390,'height':844})
    errors=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    h=login(page,'stock_audit')
    base=BASE+'/api/v1/workspaces/b/main'
    url=base+'/cafe/ingredients'
    def post(path,data,headers=h):return page.request.post(path,data=data,headers=headers)
    assert post(url,{'ingredient_id':'waste-milk','name':'شیر آزمون ضایعات','unit':'ml'}).status==200
    assert post(url+'/receipts',{'receipt_id':'waste-purchase','ingredient_id':'waste-milk','quantity':1000000,'value_rial':500000}).status==200
    before=page.request.get(base+'/cafe/inventory-valuation',headers=h).json()
    w={'waste_id':'waste-1','ingredient_id':'waste-milk','quantity':100000,'reason':'expired','notes':''}
    assert post(url+'/waste',w,{'Accept':'application/json'}).status==419
    r=post(url+'/waste',w)
    assert r.status==200,r.text()
    assert r.json()['waste']['value_rial']==50000
    assert post(url+'/waste',w).json()==r.json()
    assert post(url+'/waste',{**w,'quantity':1}).status==409
    assert post(url+'/waste',{**w,'waste_id':'too-many','quantity':900001}).status==409
    assert post(url+'/waste',{**w,'waste_id':'invalid-reason','reason':'other'}).status==422
    assert post(url+'/waste',{**w,'waste_id':'fake-cost','value_rial':0}).status==422
    after=page.request.get(base+'/cafe/inventory-valuation',headers=h).json()
    assert before['total_value_rial']-after['total_value_rial']==50000
    assert before['coffee_value_rial']==after['coffee_value_rial']
    assert after['total_value_rial']==after['coffee_value_rial']+after['ingredient_value_rial']
    assert after['ingredients']['ml']['quantity']==before['ingredients']['ml']['quantity']-100000
    page.get_by_role('link',name='مدیریت کافه').click()
    page.get_by_label('فضای کار').select_option(label='b / main')
    page.get_by_label('ماده ضایعاتی').select_option(value='waste-milk')
    page.get_by_label('مقدار ضایعات (میلی‌لیتر)').fill('۵۰')
    page.get_by_label('علت ضایعات').select_option(value='spill')
    page.get_by_role('button',name='ثبت ضایعات',exact=True).click()
    expect(page.get_by_role('status')).to_have_text('ضایعات ثبت شد.')
    stock=page.request.get(url,headers=h).json()
    milk=next(i for i in stock['ingredients'] if i['id']=='waste-milk')
    assert milk['quantity']==850000 and milk['value_rial']==425000
    page.get_by_role('button',name='دریافت ارزش موجودی').click()
    expect(page.get_by_test_id('inventory-value')).to_be_visible()
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    from datetime import datetime
    from zoneinfo import ZoneInfo
    day=datetime.fromisoformat(r.json()['waste']['created_at'].replace('Z','+00:00')).astimezone(ZoneInfo('Asia/Tehran')).date().isoformat()
    query='/cafe/report?from='+day+'&to='+day
    report=page.request.get(base+query,headers=h).json()
    assert report['waste']['ingredient_value_rial']==75000
    assert report['waste']['ingredient_records']==2
    assert report['waste']['total_value_rial']==report['waste']['coffee_value_rial']+75000
    assert report['totals']['estimated_contribution_rial']==report['totals']['revenue_rial']-report['totals']['estimated_total_cost_rial']
    page.get_by_label('از تاریخ (میلادی)').fill(day)
    page.get_by_label('تا تاریخ (میلادی)').fill(day)
    page.get_by_role('button',name='دریافت گزارش فروش').click()
    expect(page.get_by_test_id('report-waste')).to_be_visible()
    assert not errors,errors
    v=browser.new_page()
    vh=login(v,'stock_view')
    assert v.request.get(url,headers=vh).status==200
    assert v.request.post(url+'/waste',data={**w,'waste_id':'denied'},headers=vh).status==403
    assert v.request.get(base+'/cafe/inventory-valuation',headers=vh).status==403
    assert page.request.get(BASE+'/api/v1/workspaces/a/main/cafe/inventory-valuation',headers=h).status==403
    browser.close()
print('PASS ingredient waste, exact valuation, idempotency, scope and mobile UI')
