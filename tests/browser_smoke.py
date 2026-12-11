"""Browser smoke test; start a local HTTP server first."""
import json
import os
from playwright.sync_api import sync_playwright, expect
BASE = os.environ.get('DN_TEST_URL', 'http://127.0.0.1:8080/')
with sync_playwright() as p:
    browser = p.chromium.launch()
    page = browser.new_page(viewport={'width': 1280, 'height': 900})
    errors = []
    page.on('pageerror', lambda error: errors.append(str(error)))
    page.goto(BASE)
    expect(page.locator('h1')).to_have_text('نمای کلی')
    def navigate(route, title):
        page.locator(f'nav a[href="#{route}"]').click()
        expect(page.locator('h1')).to_have_text(title)
    def fill(form_type, fields):
        form = page.locator(f'form[data-type="{form_type}"]')
        for key, value in fields.items():
            field = form.locator(f'[name="{key}"]')
            if field.evaluate('(el) => el.tagName') == 'SELECT': field.select_option(value=value)
            else: field.fill(value)
        return form
    def count_events(count):
        page.wait_for_function('(n) => JSON.parse(localStorage.getItem("daneh-negar-v1") || "{}").events?.length === n', arg=count)
    navigate('lots', 'انبار دانه')
    fill('receive', {'name':'آزمون اتیوپی','origin':'اتیوپی','kind':'green','grams':'۱۰٬۰۰۰','cost':'۵۰۰۰۰۰۰'}).locator('button').click()
    count_events(1)
    fill('receive', {'name':'آزمون برزیل','origin':'برزیل','kind':'roasted','grams':'۱۰۰۰','cost':'۴۰۰۰۰۰'}).locator('button').click()
    count_events(2)
    navigate('roast', 'استودیو رست')
    fill('roast', {'name':'بچ آزمون','input':'۱۰۰۰','output':'۸۴۰','extra':'۰','profile':'مدیوم'}).locator('button').click()
    count_events(3)
    navigate('blend', 'استودیو ترکیب')
    form = fill('blend', {'name':'ترکیب آزمون','extra':'۰'})
    expect(form.locator('[name=part]')).to_have_count(2)
    form.locator('[name=part]').nth(0).fill('۲۰۰')
    form.locator('[name=part]').nth(1).fill('۳۰۰')
    expect(page.locator('#blend-total')).to_contain_text('۵۰۰')
    form.locator('button').click()
    count_events(4)
    navigate('ledger', 'دفتر موجودی')
    state = json.loads(page.evaluate('localStorage.getItem("daneh-negar-v1")'))
    blend_id = state['events'][-1]['id']
    page.locator('[name=trace]').select_option(blend_id)
    expect(page.locator('#trace')).to_contain_text('آزمون اتیوپی')
    fill('waste', {'lot':blend_id,'grams':'۲۰','reason':'آزمون ضایعات'}).locator('button').click()
    count_events(5)
    navigate('brew', 'استودیو دم‌آوری')
    fill('brew', {'lot':blend_id,'method':'اسپرسو','dose':'۲۰','yield':'۴۰','seconds':'۳۰'}).locator('button').click()
    count_events(6)
    page.set_viewport_size({'width':390,'height':844})
    navigate('home', 'نمای کلی')
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert not errors, errors
    browser.close()
print('Browser smoke passed')
