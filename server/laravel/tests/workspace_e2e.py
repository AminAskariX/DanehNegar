"""Exercise the actual Laravel server with its disposable CI database."""
from playwright.sync_api import sync_playwright, expect
BASE='http://127.0.0.1:8090'
with sync_playwright() as p:
    browser=p.chromium.launch()
    page=browser.new_page(viewport={'width':1280,'height':900})
    errors=[]
    page.on('pageerror',lambda e: errors.append(str(e)))
    page.goto(BASE+'/login')
    page.locator('[name=email]').fill('owner@example.test')
    page.locator('[name=password]').fill('only-for-ci-password')
    page.get_by_role('button',name='ورود',exact=True).click()
    expect(page.get_by_role('heading',name='نمای کلی انبار')).to_be_visible()
    def stock():
        return page.request.get(BASE+'/api/v1/workspaces/a/main/lots').json()['lots']
    def fill_action(label,fields):
        page.get_by_role('button',name=label,exact=True).click()
        form=page.locator('form.operation-form').filter(has=page.locator('button.primary.wide'))
        for k,v in fields.items():
            f=form.locator('[name='+k+']')
            if f.evaluate('(el)=>el.tagName')=='SELECT':f.select_option(v)
            else:f.fill(v)
        return form
    def commit(form):
        form.locator('button[type=submit]').click()
        expect(page.locator('#dn-status')).to_have_text('عملیات ثبت شد.')
    def find(name):
        return next(x for x in stock() if x['name']==name)
    commit(fill_action('ورود دانه',{'name':'E2E green','kind':'green','weight':'۱۰۰۰','cost':'۵۰۰۰۰۰'}))
    green=find('E2E green')
    assert green['quantity_mg']==1000000
    commit(fill_action('ثبت رست',{'name':'E2E roast','lot':green['id'],'input':'۱۰۰۰','output':'۸۴۰','cost':'۰'}))
    roasted=find('E2E roast')
    assert roasted['quantity_mg']==840000 and roasted['value_rial']==5000000
    commit(fill_action('ورود دانه',{'name':'E2E second','kind':'roasted','weight':'۵۰۰','cost':'۱۰۰۰۰۰'}))
    second=find('E2E second')
    form=fill_action('تولید ترکیب',{'name':'E2E blend','cost':'۰'})
    form.locator('[data-lot="'+roasted['id']+'"]').fill('۱۰۰')
    form.locator('[data-lot="'+second['id']+'"]').fill('۲۰۰')
    commit(form)
    blend=find('E2E blend')
    assert blend['quantity_mg']==300000
    commit(fill_action('مصرف دم‌آوری',{'lot':blend['id'],'weight':'۱۸٫۵'}))
    assert find('E2E blend')['quantity_mg']==281500
    commit(fill_action('ثبت ضایعات',{'lot':blend['id'],'weight':'۱٫۵'}))
    assert find('E2E blend')['quantity_mg']==280000
    page.locator('#dn-workspaces button').nth(1).click()
    expect(page.locator('#dn-content')).to_contain_text('west')
    expect(page.locator('tbody tr')).to_have_count(0)
    page.set_viewport_size({'width':390,'height':844})
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert not errors,errors
    page.locator('.logout').click()
    expect(page.get_by_role('heading',name='ورود به دانه‌نگار')).to_be_visible()
    browser.close()
print('PASS real Laravel browser: login, five inventory operations, branch isolation, mobile, logout')
