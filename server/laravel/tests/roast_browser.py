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
    page.set_viewport_size({'width':390,'height':844})
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert not errors,errors
    browser.close()
print('PASS Inertia roast studio: example, curves, validation and mobile')
