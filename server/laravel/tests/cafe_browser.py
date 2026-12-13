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
    # Multi-item order: two drinks share one lot, a third uses a separate lot.
    receipt2={'operation_id':'cart-coffee','action':'receive','payload':{'name':'Cart coffee','kind':'roasted','quantity_mg':100000,'value_rial':2000000}}
    assert page.request.post(base+'/operations',data=receipt2,headers=headers).status==200
    m2={'menu_id':'cart-shared','name':'ریسترتو','lot_id':'cafe-coffee','dose_mg':12000,'price_rial':800000,'extra_rial':100000}
    m3={'menu_id':'cart-separate','name':'قهوه دوم','lot_id':'cart-coffee','dose_mg':10000,'price_rial':600000,'extra_rial':0}
    for m in (m2,m3):assert page.request.post(endpoint+'/menu',data=m,headers=headers).status==200
    before=page.request.get(base+'/lots').json()
    bad={'order_id':'cart-too-many','items':[{'menu_id':menu['id'],'cups':2},{'menu_id':'cart-shared','cups':2},{'menu_id':'cart-separate','cups':1}]}
    assert page.request.post(endpoint+'/orders',data=bad,headers=headers).status==409
    assert page.request.get(base+'/lots').json()==before
    assert page.request.get(base+'/operations/cart-too-many',headers=headers).status==404
    # First lot would succeed; second lot lacks stock. Both changes must roll back.
    late={'order_id':'cart-late-failure','items':[{'menu_id':menu['id'],'cups':1},{'menu_id':'cart-separate','cups':11}]}
    assert page.request.post(endpoint+'/orders',data=late,headers=headers).status==409
    assert page.request.get(base+'/lots').json()==before
    assert page.request.get(base+'/operations/cart-late-failure',headers=headers).status==404
    assert page.request.post(endpoint+'/orders',data={'order_id':'duplicate','items':[{'menu_id':menu['id'],'cups':1}]*2},headers=headers).status==422
    page.get_by_role('button',name='به‌روزرسانی منو و موجودی').click()
    for mid in (menu['id'],'cart-shared','cart-separate'):
        page.get_by_label('نوشیدنی',exact=True).select_option(value=mid)
        page.get_by_label('تعداد فنجان').fill('۱')
        page.get_by_role('button',name='افزودن به سبد').click()
    expect(page.get_by_test_id('cart-coffee')).to_have_text('۵۰٬۰۰۰ تومان')
    expect(page.get_by_test_id('cart-revenue')).to_have_text('۲۴۰٬۰۰۰ تومان')
    page.get_by_role('button',name='ثبت یکپارچه سفارش').click()
    expect(page.get_by_role('status')).to_have_text('سفارش ثبت شد.')
    expect(page.get_by_test_id('order-cost')).to_have_text('هزینه قهوه: ۵۰٬۰۰۰ تومان')
    o=page.request.get(endpoint).json()['recent_orders'][0]
    assert o['cups']==3 and o['coffee_cost_rial']==500000 and o['estimated_total_cost_rial']==800000
    assert sum(l['coffee_cost_rial'] for l in o['lines'])==o['coffee_cost_rial']
    after=page.request.get(base+'/lots').json()
    remaining={l['id']:l['quantity_mg'] for l in after['lots']}
    assert remaining['cafe-coffee']==16000 and remaining['cart-coffee']==90000
    payload={'order_id':o['id'],'items':[{'menu_id':l['menu_id'],'cups':l['cups']} for l in reversed(o['lines'])]}
    assert page.request.post(endpoint+'/orders',data=payload,headers=headers).json()['order']==o
    assert v.request.post(endpoint+'/orders',data=payload,headers=vh).status==409
    assert page.request.get(base+'/lots').json()==after
    assert page.request.get(base+'/brew-sessions/'+o['id'],headers=headers).status==404
    movements=page.request.get(base+'/passports/cafe-coffee',headers=headers).json()['recent_consumption']
    assert len([m for m in movements if m['id']==o['id'] and m['quantity_mg']==30000 and m['action']=='cafe_sale'])==1
    # Three milligrams worth one rial: two one-milligram drinks must allocate one rial in total.
    tiny={'operation_id':'tiny-coffee','action':'receive','payload':{'name':'Rounding test','kind':'roasted','quantity_mg':3,'value_rial':1}}
    assert page.request.post(base+'/operations',data=tiny,headers=headers).status==200
    for mid in ('tiny-a','tiny-b'):
        assert page.request.post(endpoint+'/menu',data={'menu_id':mid,'name':mid,'lot_id':'tiny-coffee','dose_mg':1,'price_rial':10,'extra_rial':0},headers=headers).status==200
    round_order={'order_id':'tiny-order','items':[{'menu_id':'tiny-b','cups':1},{'menu_id':'tiny-a','cups':1}]}
    rr=page.request.post(endpoint+'/orders',data=round_order,headers=headers)
    assert rr.status==200
    r=rr.json()['order']
    assert r['coffee_cost_rial']==1
    assert [l['menu_id'] for l in r['lines']]==['tiny-a','tiny-b']
    assert [l['coffee_cost_rial'] for l in r['lines']]==[1,0]
    tiny_stock=next(l for l in page.request.get(base+'/lots').json()['lots'] if l['id']=='tiny-coffee')
    assert tiny_stock['quantity_mg']==1 and tiny_stock['value_rial']==0
    page.reload()
    page.get_by_label('فضای کار').select_option(label='b / main')
    expect(page.get_by_role('heading',name='سفارش‌های چندمحصولی اخیر')).to_be_visible()
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    page=browser.new_page(viewport={'width':390,'height':844})
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.goto(BASE+'/login')
    page.locator('[name=email]').fill('cafe_ingredients@example.test')
    page.locator('[name=password]').fill('only-for-ci-password')
    page.get_by_role('button',name='ورود',exact=True).click()
    expect(page.get_by_role('heading',name='نمای کلی انبار')).to_be_visible()
    token=page.request.get(BASE+'/session').json()['csrf_token']
    headers={'Accept':'application/json','X-CSRF-TOKEN':token}
    page.get_by_role('link',name='مدیریت کافه').click()
    page.get_by_label('فضای کار').select_option(label='b / main')
    # Ingredient recipe and weighted-average purchase cost.
    assert page.request.post(endpoint+'/ingredients',data={'ingredient_id':'milk','name':'شیر','unit':'ml'},headers=headers).status==200
    for rid,q,c in [('milk-r1',1000000,400000),('milk-r2',1000000,600000)]:
        rec={'receipt_id':rid,'ingredient_id':'milk','quantity':q,'value_rial':c}
        assert page.request.post(endpoint+'/ingredients/receipts',data=rec,headers=headers).status==200
        assert page.request.post(endpoint+'/ingredients/receipts',data=rec,headers=headers).status==200
    assert page.request.post(endpoint+'/ingredients/receipts',data={**rec,'value_rial':1},headers=headers).status==409
    milk=next(i for i in page.request.get(endpoint+'/ingredients').json()['ingredients'] if i['id']=='milk')
    assert milk['quantity']==2000000 and milk['value_rial']==1000000
    latte={'menu_id':'latte','name':'لاته','lot_id':'cart-coffee','dose_mg':10000,'price_rial':1000000,'extra_rial':0,'ingredients':[{'ingredient_id':'milk','quantity':200000}]}
    assert page.request.post(endpoint+'/menu',data=latte,headers=headers).status==200
    assert page.request.post(endpoint+'/menu',data=latte,headers=headers).status==200
    assert page.request.post(endpoint+'/menu',data={**latte,'ingredients':[]},headers=headers).status==409
    assert page.request.post(endpoint+'/sales',data={'sale_id':'bypass','menu_id':'latte','cups':1},headers=headers).status==409
    page.get_by_role('button',name='به‌روزرسانی منو و موجودی').click()
    page.get_by_label('نوشیدنی',exact=True).select_option(value='latte')
    page.get_by_label('تعداد فنجان').fill('۲')
    page.get_by_role('button',name='افزودن به سبد').click()
    expect(page.get_by_test_id('cart-ingredient-cost')).to_have_text('۲۰٬۰۰۰ تومان')
    page.get_by_role('button',name='ثبت یکپارچه سفارش').click()
    expect(page.get_by_test_id('order-ingredient-cost')).to_have_text('هزینه مواد اولیه: ۲۰٬۰۰۰ تومان')
    order=next(x for x in page.request.get(endpoint).json()['recent_orders'] if x.get('ingredient_cost_rial')==200000)
    assert order['lines'][0]['ingredients'][0]['quantity']==400000
    assert order['estimated_total_cost_rial']==600000
    stock=page.request.get(endpoint+'/ingredients').json()
    assert next(i for i in stock['ingredients'] if i['id']=='milk')['quantity']==1600000
    assert next(i for i in stock['ingredients'] if i['id']=='milk')['value_rial']==800000
    assert page.request.post(endpoint+'/orders',data={'order_id':order['id'],'items':[{'menu_id':'latte','cups':2}]},headers=headers).json()['order']==order
    assert page.request.get(endpoint+'/ingredients').json()==stock
    before=page.request.get(base+'/lots').json()
    # Valid coffee dose, insufficient milk. Both journals must remain unchanged.
    big={**latte,'menu_id':'big-latte','dose_mg':1000,'ingredients':[{'ingredient_id':'milk','quantity':2000000}]}
    assert page.request.post(endpoint+'/menu',data=big,headers=headers).status==200
    assert page.request.post(endpoint+'/orders',data={'order_id':'no-milk','items':[{'menu_id':'big-latte','cups':1}]},headers=headers).status==409
    assert page.request.get(base+'/lots').json()==before
    assert page.request.get(endpoint+'/ingredients').json()==stock
    assert v.request.post(endpoint+'/ingredients',data={'ingredient_id':'forbidden','name':'x','unit':'g'},headers=vh).status==403
    assert page.request.post(endpoint+'/ingredients/receipts',data={'receipt_id':'invalid-receipt','ingredient_id':'milk','quantity':0,'value_rial':0},headers=headers).status==422
    assert page.request.post(endpoint+'/menu',data={**latte,'menu_id':'invalid-recipe','ingredients':[{'ingredient_id':'milk','quantity':0}]},headers=headers).status==422
    assert page.request.post(endpoint+'/menu',data={**latte,'menu_id':'foreign-recipe','ingredients':[{'ingredient_id':'missing','quantity':1}]},headers=headers).status==404
    assert not any(m['id']=='foreign-recipe' for m in page.request.get(endpoint).json()['menu'])
    assert page.request.get(BASE+'/api/v1/workspaces/a/main/cafe/ingredients',headers=headers).status==403
    page.get_by_role('button',name='به‌روزرسانی منو و موجودی').click()
    page.get_by_label('نام ماده اولیه').fill('لیوان')
    page.get_by_label('واحد ماده').select_option(value='piece')
    page.get_by_role('button',name='ثبت ماده اولیه').click()
    expect(page.get_by_role('status')).to_have_text('ماده اولیه ثبت شد.')
    page.get_by_label('ماده خریداری‌شده').select_option(label='لیوان')
    page.get_by_label('مقدار خرید (عدد)').fill('۱۰')
    page.get_by_label('ارزش کل خرید (تومان)').fill('۱۰۰۰۰')
    page.get_by_role('button',name='ثبت رسید خرید').click()
    expect(page.get_by_role('status')).to_have_text('رسید خرید ثبت شد.')
    cup=next(i for i in page.request.get(endpoint+'/ingredients').json()['ingredients'] if i['name']=='لیوان')
    assert cup['quantity']==10 and cup['value_rial']==100000
    page.get_by_label('نام نوشیدنی').fill('قهوه بیرون‌بر')
    page.get_by_label('محموله قهوه').select_option(value='cart-coffee')
    page.get_by_label('قیمت فروش (تومان)').fill('۱۲۰۰۰۰')
    page.get_by_role('button',name='افزودن ماده به دستور').click()
    page.get_by_label('ماده 1',exact=True).select_option(value=cup['id'])
    page.get_by_label('مقدار (عدد)',exact=True).fill('۱')
    page.get_by_role('button',name='ثبت نوشیدنی').click()
    expect(page.get_by_role('status')).to_have_text('نوشیدنی ثبت شد.')
    takeaway_response=page.request.get(endpoint,headers=headers)
    assert takeaway_response.status==200,takeaway_response.status
    takeaway=next(m for m in takeaway_response.json()['menu'] if m['name']=='قهوه بیرون‌بر')
    assert takeaway['ingredients'][0]['ingredient_id']==cup['id'] and takeaway['ingredients'][0]['quantity']==1
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    # Retire a recipe without modifying earlier receipts; reject stale carts.
    old=next(x for x in page.request.get(endpoint).json()['recent_orders'] if x.get('ingredient_cost_rial')==200000)
    revision={**latte,'menu_id':'latte-v2','previous_menu_id':'latte','price_rial':1200000}
    assert page.request.post(endpoint+'/menu',data=revision,headers=headers).status==200
    assert page.request.post(endpoint+'/menu',data=revision,headers=headers).status==200
    assert page.request.post(endpoint+'/menu',data={**revision,'menu_id':'latte-v3'},headers=headers).status==409
    active=page.request.get(endpoint).json()['menu']
    assert not any(m['id']=='latte' for m in active)
    archived=page.request.get(endpoint+'?archived=1').json()['menu']
    assert next(m for m in archived if m['id']=='latte')['successor_id']=='latte-v2'
    assert page.request.post(endpoint+'/orders',data={'order_id':'stale-latte','items':[{'menu_id':'latte','cups':1}]},headers=headers).status==409
    assert page.request.post(endpoint+'/orders',data={'order_id':old['id'],'items':[{'menu_id':'latte','cups':2}]},headers=headers).json()['order']==old
    assert v.request.post(endpoint+'/menu/archive',data={'menu_id':'latte-v2'},headers=vh).status==403
    assert page.request.post(endpoint+'/menu/archive',data={'menu_id':'latte-v2'},headers=headers).status==200
    assert page.request.post(endpoint+'/menu/archive',data={'menu_id':'latte-v2'},headers=headers).status==200
    assert page.request.post(endpoint+'/orders',data={'order_id':'archived-latte','items':[{'menu_id':'latte-v2','cups':1}]},headers=headers).status==409
    # Report must match all immutable receipts, even after menu revision/archive.
    from datetime import datetime
    from zoneinfo import ZoneInfo
    day=datetime.fromisoformat(old['recorded_at'].replace('Z','+00:00')).astimezone(ZoneInfo('Asia/Tehran')).date().isoformat()
    query='/report?from='+day+'&to='+day
    rr=page.request.get(endpoint+query,headers=headers)
    assert rr.status==200,rr.status
    report=rr.json()
    receipts=page.request.get(endpoint,headers=headers).json()
    all_receipts=receipts['recent_sales']+receipts['recent_orders']
    same_day=[r for r in all_receipts if datetime.fromisoformat(r['recorded_at'].replace('Z','+00:00')).astimezone(ZoneInfo('Asia/Tehran')).date().isoformat()==day]
    assert report['totals']['receipts']==len(same_day)
    assert report['totals']['revenue_rial']==sum(r['revenue_rial'] for r in same_day)
    assert report['totals']['ingredient_cost_rial']==sum(r.get('ingredient_cost_rial',0) for r in same_day)
    assert report['totals']['estimated_contribution_rial']==report['totals']['revenue_rial']-report['totals']['estimated_total_cost_rial']
    assert v.request.get(endpoint+query,headers=vh).status==403
    assert page.request.get(endpoint+'/report?from=2020-01-01&to=2025-01-01',headers=headers).status==422
    assert page.request.get(endpoint+'/report?from=2000-01-01&to=2000-01-01',headers=headers).json()['totals']['revenue_rial']==0
    page.get_by_label('از تاریخ (میلادی)').fill(day)
    page.get_by_label('تا تاریخ (میلادی)').fill(day)
    page.get_by_role('button',name='دریافت گزارش فروش').click()
    expect(page.get_by_test_id('report-revenue')).to_be_visible()
    with page.expect_download() as downloaded:
        page.get_by_role('button',name='CSV فروش روزانه').click()
    import csv
    with open(downloaded.value.path(),encoding='utf-8-sig',newline='') as f:
        rows=list(csv.DictReader(f))
    assert rows[-1]['date_gregorian']=='TOTAL'
    assert int(rows[-1]['revenue_rial'])==report['totals']['revenue_rial']
    with page.expect_download() as downloaded:
        page.get_by_role('button',name='CSV نسخه‌های پرفروش').click()
    with open(downloaded.value.path(),encoding='utf-8-sig',newline='') as f:
        rows=list(csv.DictReader(f))
    assert len(rows)==len(report['top_menu_versions'])
    page.get_by_role('button',name='ماه شمسی قبل',exact=True).click()
    assert page.get_by_label('از تاریخ (میلادی)').input_value() < page.get_by_label('تا تاریخ (میلادی)').input_value()
    expect(page.get_by_test_id('report-revenue')).to_have_count(0)
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert not errors,errors
    browser.close()
print('PASS cafe browser: menu, atomic sale, receipt, replay, stock, overflow rollback and isolation')
