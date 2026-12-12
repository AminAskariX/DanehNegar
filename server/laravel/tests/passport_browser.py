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
    login(page,'passport')
    base=BASE+'/api/v1/workspaces/a/main'
    lots=page.request.get(base+'/lots').json()['lots']
    ids={l['name']:l['id'] for l in lots}
    green,roast,blend,second=[ids['E2E '+n] for n in ('green','roast','blend','second')]
    page.get_by_role('link',name='شناسنامه قهوه').click()
    page.get_by_label('فضای کار').select_option(label='رستری دانه‌نگار / main')
    page.get_by_label('محموله',exact=True).select_option(value=green)
    expect(page.get_by_test_id('passport-name')).to_have_text('E2E green')
    page.get_by_label('کشور',exact=True).fill('اتیوپی')
    page.get_by_role('button',name='ثبت منشأ اعلامی').click()
    expect(page.get_by_role('status')).to_have_text('منشأ اعلامی ثبت شد.')
    csrf=page.request.get(BASE+'/session').json()['csrf_token']
    headers={'Accept':'application/json','X-CSRF-TOKEN':csrf}
    url=base+'/passports'
    d=page.request.get(url+'/'+green).json()
    origin=d['nodes'][0]['origin']['declaration']
    assert origin['country']=='اتیوپی' and origin['region'] is None
    assert page.request.post(url+'/'+green+'/origin',data=origin,headers=headers).status==200
    assert page.request.post(url+'/'+green+'/origin',data={**origin,'country':'changed'},headers=headers).status==409
    assert page.request.post(url+'/'+blend+'/origin',data=origin,headers=headers).status==404
    assert page.request.post(url+'/'+green+'/origin',data=origin,headers={'Accept':'application/json'}).status==419
    assert page.request.get(BASE+'/api/v1/workspaces/b/main/passports',headers=headers).status==403
    d=page.request.get(url+'/'+blend).json()
    assert len(d['nodes'])==4 and len(d['edges'])==3
    assert {(e['from'],e['to'],e['quantity_mg']) for e in d['edges']}=={(green,roast,1000000),(roast,blend,100000),(second,blend,200000)}
    assert d['nodes'][0]['original']['quantity_mg']==300000
    assert d['nodes'][0]['lot']['quantity_mg']==280000
    assert {m['action'] for m in d['recent_consumption']}=={'brew','waste'}
    r=page.request.get(url+'/'+roast).json()
    assert r['has_roast_profile'] and len(r['recent_sensory'])==2
    page.get_by_label('جست‌وجوی محموله').fill('E2E blend')
    page.get_by_role('button',name='جست‌وجو',exact=True).click()
    page.get_by_label('محموله',exact=True).select_option(value=blend)
    expect(page.get_by_test_id('remaining')).to_have_text('۲۸۰ گرم')
    expect(page.get_by_text('اتیوپی',exact=True)).to_be_visible()
    assert page.request.get(base+'/lots').json()['lots']==lots
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert not errors,errors
    # A shared ancestor must be a single node with both genuine consumption edges.
    nested={'operation_id':'passport-nested','action':'blend','payload':{'name':'Nested blend','components':[{'lot':roast,'quantity_mg':1000},{'lot':blend,'quantity_mg':1000}],'extra_rial':0}}
    assert page.request.post(base+'/operations',data=nested,headers=headers).status==200
    d=page.request.get(url+'/passport-nested').json()
    assert len(d['nodes'])==5 and len(d['edges'])==5
    assert len([n for n in d['nodes'] if n['lot']['id']==roast])==1
    assert {(e['from'],e['to']) for e in d['edges'] if e['from']==roast}=={(roast,blend),(roast,'passport-nested')}
    assert page.request.get(url+'/not-a-lot',headers=headers).status==404
    v=browser.new_page()
    login(v,'sensory_view')
    token=v.request.get(BASE+'/session').json()['csrf_token']
    assert v.request.get(url+'/'+blend).status==200
    assert v.request.post(url+'/'+green+'/origin',data=origin,headers={'Accept':'application/json','X-CSRF-TOKEN':token}).status==403
    browser.close()
print('PASS passport browser: lineage, declared origin, stock, quality and scope')
