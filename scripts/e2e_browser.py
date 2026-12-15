"""
End-to-end browser test (Chromium via Playwright) against a running copy of the site.
Usage:  python3 scripts/e2e_browser.py http://127.0.0.1:8010 path/to/database.sqlite
Checks the spec's B-series: validation, success, double click, English, offline queue, UTM, WhatsApp links, layout widths.
"""
import json, random, sqlite3, sys, time, os
from playwright.sync_api import sync_playwright

BASE, DB = sys.argv[1], sys.argv[2]
SHOTS = os.environ.get('SHOTS', '/tmp/e2e-shots')
os.makedirs(SHOTS, exist_ok=True)
results = []
R = f'{random.randint(0, 9999):04d}'  # unique phones per run: 0559XXXX..
ph = lambda n: f'0559{R}{n:02d}'
full = lambda n: f'+9665 59{R}{n:02d}'.replace(' ', '')

def check(name, ok, detail=''):
    results.append((name, bool(ok), detail))
    print(('PASS ' if ok else 'FAIL ') + name + (f'  [{detail}]' if detail else ''))

def rows(where='1=1', args=()):
    con = sqlite3.connect(DB); con.row_factory = sqlite3.Row
    r = [dict(x) for x in con.execute(f'select * from leads where {where} order by id', args)]
    con.close(); return r

def fill(page, phone, name='E2E Test'):
    page.fill('#nm', name); page.fill('#co', 'TEST — E2E'); page.fill('#em', 'e2e@example.com'); page.fill('#ph', phone)
    page.select_option('#hasCo', 'no'); page.select_option('#sub', 'yes'); page.select_option('#city', 'jeddah'); page.select_option('#act', 'trade')

with sync_playwright() as p:
    b = p.chromium.launch()
    errors = []

    # ---- layout: no horizontal scroll at any width (spec 8)
    ctx = b.new_context(viewport={'width': 1440, 'height': 900})
    page = ctx.new_page(); page.on('pageerror', lambda e: errors.append(str(e)))
    page.on('console', lambda m: m.type == 'error' and 'fonts.g' not in m.text and 'ERR_' not in m.text and errors.append(m.text))
    page.goto(BASE + '/', wait_until='load')
    for w in [360, 375, 390, 430, 768, 1024, 1280, 1440, 1920]:
        page.set_viewport_size({'width': w, 'height': 900}); page.wait_for_timeout(150)
        sw = page.evaluate('document.documentElement.scrollWidth')
        check(f'no horizontal scroll @{w}px', sw <= w, f'scrollWidth={sw}')
    page.set_viewport_size({'width': 1440, 'height': 900}); page.wait_for_timeout(2500)
    page.screenshot(path=f'{SHOTS}/desktop-ar.png')
    page.screenshot(path=f'{SHOTS}/desktop-ar-full.png', full_page=True)

    # ---- WhatsApp links + colour
    hrefs = page.eval_on_selector_all('a[href^="https://wa.me/"]', 'els => els.map(e => e.href)')
    check('3 WhatsApp links point to the configured number', len(hrefs) >= 3 and all('wa.me/966575270141' in h for h in hrefs), str(len(hrefs)))
    bg = page.eval_on_selector('#waTop', 'e => getComputedStyle(e).backgroundColor')
    fab = page.eval_on_selector('#waFab', 'e => getComputedStyle(e).backgroundColor')
    check('WhatsApp buttons are green #25D366', bg == 'rgb(37, 211, 102)' and fab == 'rgb(37, 211, 102)', f'{bg} / {fab}')
    check('14 journey cards rendered', page.locator('#steps li').count() == 14)

    # ---- B3: empty submit
    reqs = []
    page.on('request', lambda r: r.method == 'POST' and reqs.append(r.url))
    page.click('#sb'); page.wait_for_timeout(300)
    invalid = page.eval_on_selector_all('#bf [aria-invalid="true"]', 'els => els.map(e => e.id)')
    check('B3 empty submit marks all 8 fields', len(invalid) == 8, ','.join(invalid))
    check('B3 focus goes to the name field', page.evaluate('document.activeElement.id') == 'nm')
    check('B3 nothing sent to the server', not reqs)
    check('B3 error message shown', 'كمّل الخانات' in page.inner_text('#er'))

    # ---- B8 / B7: bad email + landline
    fill(page, '0451234567'); page.fill('#em', 'abc@'); page.click('#sb'); page.wait_for_timeout(200)
    bad = page.eval_on_selector_all('#bf [aria-invalid="true"]', 'els => els.map(e => e.id)')
    check('B7/B8 landline + bad email rejected in the browser', bad == ['em', 'ph'], ','.join(bad))

    # ---- B1 + B2: valid submit, clicked 5 times fast
    before = len(rows())
    fill(page, ph(1).translate(str.maketrans('0123456789', '٠١٢٣٤٥٦٧٨٩')))  # Arabic-Indic digits
    page.wait_for_timeout(3100)
    t0 = time.time()
    page.evaluate("() => { const b = document.getElementById('sb'); for (let i = 0; i < 5; i++) b.click(); }")
    page.wait_for_selector('#doneBox:not([hidden])', timeout=10000)
    took = time.time() - t0
    after = rows()
    check('B1 success shown after server confirmed', page.is_visible('text=تم حجز استشارتك'), f'{took:.2f}s')
    check('B2 five fast clicks → exactly one row', len(after) == before + 1, f'{len(after) - before} rows')
    last = after[-1]
    check('B4 Arabic-Indic digits saved as +9665…', last['phone'] == full(1), last['phone'])
    code = page.inner_text('#doneBox b[dir=ltr]')
    check('success shows the same request number as the DB', code == last['code'], code)
    wa_ok = page.get_attribute('#doneBox a.btn.wa', 'href')
    check('B14 success WhatsApp message carries name, company and code', code in wa_ok and 'wa.me/966575270141' in wa_ok)
    page.screenshot(path=f'{SHOTS}/desktop-success.png')
    ctx.close()

    # ---- B9/B10 UTM kept across pages + B13 English
    ctx = b.new_context(viewport={'width': 390, 'height': 844}, is_mobile=True, has_touch=True)
    page = ctx.new_page(); page.on('pageerror', lambda e: errors.append(str(e)))
    page.goto(BASE + '/?utm_source=meta&utm_campaign=test1&utm_content=video-a&fbclid=ABC', wait_until='load')
    page.goto(BASE + '/privacy'); page.goto(BASE + '/', wait_until='load')
    page.click('#lang'); page.wait_for_timeout(200)
    check('English switch flips to ltr', page.evaluate('document.documentElement.dir') == 'ltr' and 'Confirm your consultation' in page.inner_text('#bf h2'))
    page.screenshot(path=f'{SHOTS}/mobile-en.png')
    fill(page, ph(2), 'Mobile EN'); page.wait_for_timeout(3100); page.click('#sb')
    page.wait_for_selector('#doneBox:not([hidden])', timeout=10000)
    r = rows(f"phone='{full(2)}'")[-1]
    check('B9/B10 UTM + click id survived a page change', (r['source'], r['utm_campaign'], r['utm_content'], r['click_id']) == ('meta', 'test1', 'video-a', 'ABC'), str((r['source'], r['utm_campaign'], r['click_id'])))
    check('B13 English page stored lang=en, device=mobile', r['lang'] == 'en' and r['device'] == 'mobile')
    page.reload(); check('language choice remembered after reload', page.evaluate('document.documentElement.lang') == 'en')
    ctx.close()

    # ---- B11 offline: request queued, sent on next visit
    ctx = b.new_context(viewport={'width': 375, 'height': 667}, is_mobile=True)
    page = ctx.new_page(); page.on('pageerror', lambda e: errors.append(str(e)))
    page.goto(BASE + '/', wait_until='load')
    page.screenshot(path=f'{SHOTS}/mobile-375.png')
    fill(page, ph(3), 'Offline Person'); page.wait_for_timeout(3100)
    ctx.set_offline(True); page.click('#sb')
    page.wait_for_function("document.getElementById('er').textContent.includes('اتحفظ')", timeout=70000)  # 6 patient tries first
    check('B11 offline → failure message, no fake success', page.is_hidden('#doneBox'))
    check('B11 offline → WhatsApp fallback link', page.locator('#er a[href^="https://wa.me/"]').count() == 1)
    q = page.evaluate("JSON.parse(localStorage.getItem('cm-lead-queue')||'[]').length")
    check('B11 request kept in the browser queue', q == 1, str(q))
    check('B11 nothing reached the DB while offline', not rows(f"phone='{full(3)}'"))
    ctx.set_offline(False); page.reload(wait_until='load'); page.wait_for_timeout(2500)
    check('B11 queued request delivered after reconnect', len(rows(f"phone='{full(3)}'")) == 1)
    check('B11 queue emptied', page.evaluate("JSON.parse(localStorage.getItem('cm-lead-queue')||'[]').length") == 0)
    ctx.close()

    # ---- B11b connection comes back on the same visit: queued booking is sent and the success screen appears
    ctx = b.new_context(viewport={'width': 390, 'height': 844}, is_mobile=True)
    page = ctx.new_page(); page.on('pageerror', lambda e: errors.append(str(e)))
    page.goto(BASE + '/', wait_until='load')
    fill(page, ph(5), 'Comeback Person'); page.wait_for_timeout(3100)
    ctx.set_offline(True); page.click('#sb')
    page.wait_for_function("document.getElementById('er').textContent.includes('اتحفظ')", timeout=70000)
    ctx.set_offline(False); page.evaluate("dispatchEvent(new Event('online'))")
    page.wait_for_selector('#doneBox:not([hidden])', timeout=20000)
    code = page.locator('#doneBox').inner_text()
    r = rows(f"phone='{full(5)}'")
    check('B11b back online → booking saved once and success shown on the same visit', len(r) == 1 and r[0]['code'] in code, r[0]['code'] if r else 'none')
    ctx.close()

    # ---- B12 broken endpoint never shows success
    ctx = b.new_context(); page = ctx.new_page()
    page.route('**/leads', lambda route: route.fulfill(status=500, body='{"message":"Server Error"}', content_type='application/json'))
    page.goto(BASE + '/', wait_until='load'); fill(page, ph(4)); page.wait_for_timeout(3100); page.click('#sb')
    page.wait_for_function("document.getElementById('er').textContent.length > 5", timeout=70000)
    check('B12 server error → no "booked" message', page.is_hidden('#doneBox'))
    ctx.close()

    # ---- session expired while the page was open (419) → new token fetched, request still saved
    ctx = b.new_context(); page = ctx.new_page(); page.on('pageerror', lambda e: errors.append(str(e)))
    page.goto(BASE + '/', wait_until='load')
    fill(page, ph(5), 'Token Retry'); page.wait_for_timeout(3100)
    ctx.clear_cookies()
    statuses = []
    page.on('response', lambda r: r.url.endswith('/leads') and statuses.append(r.status))
    page.click('#sb'); page.wait_for_selector('#doneBox:not([hidden])', timeout=15000)
    check('expired session: 419 then automatic retry succeeds', statuses[:1] == [419] and 200 in statuses and len(rows(f"phone='{full(5)}'")) == 1, str(statuses))
    ctx.close()

    check('no JavaScript errors on any page', not errors, '; '.join(errors[:3]))
    b.close()

failed = [r for r in results if not r[1]]
print(f'\n{len(results) - len(failed)}/{len(results)} browser checks passed')
json.dump([{'check': n, 'pass': o, 'detail': d} for n, o, d in results], open(f'{SHOTS}/results.json', 'w'), ensure_ascii=False, indent=1)
sys.exit(1 if failed else 0)
