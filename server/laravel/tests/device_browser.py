from playwright.sync_api import sync_playwright,expect
import csv
BASE='http://127.0.0.1:8090'
with sync_playwright() as p:
    browser=p.chromium.launch()
    page=browser.new_page(viewport={'width':390,'height':844},accept_downloads=True)
    errors=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.goto(BASE+'/devices')
    expect(page.locator('[name=email]')).to_be_visible()
    page.locator('[name=email]').fill('device_test@example.test')
    page.locator('[name=password]').fill('only-for-ci-password')
    page.get_by_role('button',name='ورود',exact=True).click()
    page.goto(BASE+'/devices')
    expect(page.get_by_role('heading',name='مرکز تجهیزات')).to_be_visible()
    expect(page.get_by_role('button',name='دریافت CSV')).to_be_disabled()
    page.get_by_role('button',name='شروع شبیه‌سازی').click()
    expect(page.get_by_role('button',name='شروع شبیه‌سازی')).to_be_disabled()
    expect(page.get_by_test_id('device-flow')).not_to_have_text('— گرم/ثانیه',timeout=8000)
    page.get_by_role('button',name='پایان ثبت').click()
    with page.expect_download() as download:
        page.get_by_role('button',name='دریافت CSV').click()
    with open(download.value.path(),encoding='utf-8') as f:
        rows=list(csv.DictReader(f))
    assert len(rows)>=8 and all(r['source']=='simulator' for r in rows)
    assert rows[0]['elapsed_ms']=='0'
    assert all(int(b['elapsed_ms'])>int(a['elapsed_ms']) for a,b in zip(rows,rows[1:]))
    page.get_by_role('button',name='پاک کردن ثبت').click()
    expect(page.get_by_role('button',name='دریافت CSV')).to_be_disabled()
    # Reopen the exact exported recording; malformed input must leave it intact.
    page.locator('input[type=file]').set_input_files(download.value.path())
    expect(page.get_by_role('heading',name='بازبینی فایل ثبت')).to_be_visible()
    expect(page.get_by_role('button',name='دریافت CSV')).to_be_enabled()
    before=page.get_by_test_id('device-count').inner_text()
    page.locator('input[type=file]').set_input_files({'name':'invalid.csv','mimeType':'text/csv','buffer':b'source,elapsed_ms,weight_mg\nmanual,0,0\nbluetooth,1,1\n'})
    expect(page.get_by_role('alert')).to_contain_text('منابع ثبت نباید ترکیب شوند')
    expect(page.get_by_test_id('device-count')).to_have_text(before)
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    # Synthetic GATT transport: tests browser integration, not physical hardware.
    page.add_init_script("""
    (() => {
      const service='8e8f2100-6741-4a52-bdd7-6c8c42e53271',weight='8e8f2101-6741-4a52-bdd7-6c8c42e53271';
      const device=new EventTarget(),ch=new EventTarget();
      let timer=null,mg=1000;
      ch.startNotifications=async()=>{timer=setInterval(()=>{
        const data=new DataView(new ArrayBuffer(4)); data.setInt32(0,mg,true);mg+=250;
        ch.value=data;ch.dispatchEvent(new Event('characteristicvaluechanged'));
      },250);return ch;};
      device.gatt={connected:false,async connect(){this.connected=true;return this;},
        disconnect(){this.connected=false;clearInterval(timer);device.dispatchEvent(new Event('gattserverdisconnected'));},
        async getPrimaryService(id){if(id!==service)throw Error('wrong service');return {async getCharacteristic(id){if(id!==weight)throw Error('wrong characteristic');return ch;}};}};
      Object.defineProperty(navigator,'bluetooth',{configurable:true,value:{async requestDevice(options){
        if(options.filters.length!==1||options.filters[0].services[0]!==service)throw Error('wrong filter');
        return device;
      }}});
      window.mockScaleDisconnect=()=>device.gatt.disconnect();
    })();
    """)
    page.reload()
    page.get_by_role('button',name='انتخاب ترازوی Bluetooth').click()
    expect(page.get_by_role('heading',name='ثبت Bluetooth LE')).to_be_visible()
    expect(page.get_by_test_id('device-flow')).not_to_have_text('— گرم/ثانیه',timeout=8000)
    page.evaluate('window.mockScaleDisconnect()')
    expect(page.get_by_role('alert')).to_contain_text('ارتباط با ترازو قطع شد')
    with page.expect_download() as ble:
        page.get_by_role('button',name='دریافت CSV').click()
    with open(ble.value.path(),encoding='utf-8') as f:
        samples=list(csv.DictReader(f))
    assert len(samples)>=8 and all(x['source']=='bluetooth' for x in samples)
    assert samples[0]['elapsed_ms']=='0' and samples[0]['weight_mg']=='1000'
    assert all(int(b['elapsed_ms'])>int(a['elapsed_ms']) for a,b in zip(samples,samples[1:]))
    assert not errors,errors
    browser.close()
print('PASS Device Hub simulator, ordered capture, CSV, reset and mobile layout')
