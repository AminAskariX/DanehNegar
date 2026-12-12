from playwright.sync_api import sync_playwright,expect
BASE='http://127.0.0.1:8090'
with sync_playwright() as p:
    browser=p.chromium.launch()
    page=browser.new_page(viewport={'width':390,'height':844})
    errors=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.goto(BASE+'/login')
    page.locator('[name=email]').fill('owner@example.test')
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
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert not errors,errors
    browser.close()
print('PASS Brew Studio browser: ratios, TDS, validation and mobile')
