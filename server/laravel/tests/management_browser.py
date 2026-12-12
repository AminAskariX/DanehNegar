"""Run against the real disposable Laravel CI server after management_integration.py."""
from playwright.sync_api import sync_playwright, expect
BASE='http://127.0.0.1:8090'
def sign_in(page,user):
    page.goto(BASE+'/login')
    page.locator('[name=email]').fill(user+'@example.test')
    page.locator('[name=password]').fill('only-for-ci-password')
    page.get_by_role('button',name='ورود',exact=True).click()
    expect(page.get_by_role('heading',name='نمای کلی انبار')).to_be_visible()
with sync_playwright() as p:
    browser=p.chromium.launch()
    page=browser.new_page(viewport={'width':1280,'height':900})
    errors=[]
    page.on('pageerror',lambda e: errors.append(str(e)))
    sign_in(page,'owner')
    page.get_by_role('link',name='مدیریت سازمان و کارکنان').click()
    expect(page.get_by_role('heading',name='رستری',exact=True)).to_be_visible()
    form=page.locator('form[data-action$="/name"]')
    form.locator('[name=name]').fill('رستری دانه‌نگار')
    form.get_by_role('button').click()
    expect(page.get_by_role('heading',name='رستری دانه‌نگار',exact=True)).to_be_visible()
    form=page.locator('form[data-action$="/branches"]')
    form.locator('[name=name]').fill('شعبه مرورگر')
    form.get_by_role('button').click()
    expect(page.locator('table').first).to_contain_text('شعبه مرورگر')
    staff=page.locator('form[data-action$="/members/viewer"]')
    staff.locator('[name=branch_id]').select_option(label='شعبه مرورگر')
    staff.locator('[name=role]').select_option('roaster')
    staff.locator('[name=active]').select_option('1')
    with page.expect_navigation(wait_until='domcontentloaded'):
        staff.get_by_role('button').click()
    expect(page.locator('form[data-action$="/members/viewer"] [name=role]')).to_have_value('roaster')
    expect(page.locator('form[data-action$="/members/viewer"] [name=active]')).to_have_value('1')
    page.set_viewport_size({'width':390,'height':844})
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert not errors,errors
    v=browser.new_page()
    sign_in(v,'viewer')
    expect(v.locator('#dn-content')).to_contain_text('شعبه مرورگر')
    expect(v.locator('#dn-manage')).to_be_hidden()
    assert v.goto(BASE+'/organizations/a/manage').status==403
    browser.close()
print('PASS real management browser: organization, branch, roles and mobile')
