"""Browser test of the ad pixels, without reaching any ad platform.

The page is opened under a public-looking host (so pixels are on), every platform script is answered by a stand-in that
records the calls the page makes, and the test checks: scripts are fetched only after the page has loaded; PageView once
per platform; Lead once per saved booking with the booking's code as the event id (none for a failed booking); Contact on
a WhatsApp click.

Needs: the app served on 127.0.0.1:8099 and pixel IDs saved in its database.
Run:   python3 scripts/pixels_e2e.py
"""
import asyncio
import json
import sys

from playwright.async_api import async_playwright

HOST = 'http://www.creativemark.test:8099'

# Stand-ins for the platforms' scripts: replay what the page queued before they "loaded", then record every later call.
REC = "window.__px=window.__px||[];window.__pxLoadedAfterLoad=window.__pxLoadedAfterLoad||{};"
FAKE = {
    'connect.facebook.net': REC + "__pxLoadedAfterLoad.meta=document.readyState==='complete';"
        "fbq.queue.forEach(function(a){__px.push(['meta'].concat([].slice.call(a)))});fbq.queue=[];"
        "fbq.callMethod=function(){__px.push(['meta'].concat([].slice.call(arguments)))};",
    'sc-static.net': REC + "__pxLoadedAfterLoad.snap=document.readyState==='complete';"
        "snaptr.queue.forEach(function(a){__px.push(['snap'].concat([].slice.call(a)))});snaptr.queue=[];"
        "snaptr.handleRequest=function(){__px.push(['snap'].concat([].slice.call(arguments)))};",
    'analytics.tiktok.com': REC + "__pxLoadedAfterLoad.tiktok=document.readyState==='complete';"
        "ttq.forEach(function(a){__px.push(['tiktok'].concat(a))});ttq.length=0;"
        "ttq.methods.forEach(function(m){ttq[m]=function(){__px.push(['tiktok',m].concat([].slice.call(arguments)))}});",
    'googletagmanager.com': REC + "__pxLoadedAfterLoad.google=document.readyState==='complete';"
        "dataLayer.forEach(function(a){__px.push(['google'].concat([].slice.call(a)))});"
        "dataLayer.push=function(a){__px.push(['google'].concat([].slice.call(a)))};",
}


def count(events, platform, *match):
    return sum(1 for e in events if e[0] == platform and all(m in json.dumps(e, ensure_ascii=False, default=str) for m in match))


async def run(lang='', width=390, fail=False):
    async with async_playwright() as p:
        b = await p.chromium.launch(args=['--host-resolver-rules=MAP www.creativemark.test 127.0.0.1'])
        ctx = await b.new_context(viewport={'width': width, 'height': 844})
        hits = []

        async def platform(route):
            url = route.request.url
            key = next(k for k in FAKE if k in url)
            hits.append(key)
            await route.fulfill(status=200, content_type='application/javascript', body=FAKE[key])
        for k in FAKE:
            await ctx.route(f'**/*{k}*/**', platform)
        if fail:   # the server refuses the booking: no Lead may be sent
            await ctx.route('**/leads', lambda r: r.fulfill(status=422, content_type='application/json', body='{"message":"x","errors":{"phone":["x"]}}') if r.request.method == 'POST' else r.continue_())

        pg = await ctx.new_page()
        errors = []
        pg.on('pageerror', lambda e: errors.append(str(e)))
        await pg.goto(f'{HOST}/{lang}', wait_until='load')
        await pg.wait_for_function('Object.keys(window.__pxLoadedAfterLoad||{}).length === 4', timeout=8000)
        after_load = await pg.evaluate('window.__pxLoadedAfterLoad')

        await pg.wait_for_timeout(3500)   # a person takes a few seconds; faster fills are refused as bots
        await pg.fill('[name=name]', 'Pixel Test')
        await pg.fill('[name=phone]', '0551112233')
        for sel in ['[name=hasCo][value=no]', '[name=sub][value=no]', '[name=start][value=month]']:
            await pg.locator(sel).check(force=True)
        await pg.select_option('[name=act]', 'trade')
        await pg.locator('#s7 button[type=submit]').click()
        await pg.wait_for_timeout(3500)
        code = await pg.evaluate("(document.body.innerText.match(/CM-\\d{8}-[A-Z0-9]{6}/)||[''])[0]")
        await pg.locator('a[href^="https://wa.me/"]').first.evaluate('a => { a.addEventListener("click", e => e.preventDefault(), {once: true}); a.click(); }')
        await pg.wait_for_timeout(300)
        events = await pg.evaluate('window.__px')
        await b.close()

    res = {
        'page': f'/{lang} @{width}px' + (' (booking refused)' if fail else ''),
        'scripts fetched after load': after_load,
        'each platform script fetched once': {k: hits.count(k) for k in FAKE},
        'PageView': [count(events, 'meta', 'PageView'), count(events, 'tiktok', '"page"'), count(events, 'snap', 'PAGE_VIEW'), count(events, 'google', '"config"', 'AW-')],
        'GA4 config': count(events, 'google', '"config"', 'G-'),
        'booking code': code or None,
        'Lead': [count(events, 'meta', 'Lead'), count(events, 'tiktok', 'SubmitForm'), count(events, 'snap', 'SIGN_UP'), count(events, 'google', 'conversion')],
        'GA4 generate_lead': count(events, 'google', 'generate_lead'),
        'Lead carries the code': bool(code) and all(count(events, p, code) == 1 for p in ['meta', 'tiktok', 'snap']) and count(events, 'google', code) == 2,
        'Contact (WhatsApp)': [count(events, 'meta', 'Contact'), count(events, 'tiktok', 'Contact'), count(events, 'snap', 'CUSTOM_EVENT_1'), count(events, 'google', 'whatsapp')],
        'page errors': errors,
    }
    ok = (all(after_load.values()) and all(v == 1 for v in res['each platform script fetched once'].values())
          and res['PageView'] == [1, 1, 1, 1] and res['GA4 config'] == 1 and res['Contact (WhatsApp)'] == [1, 1, 1, 1] and not errors
          and ((res['Lead'] == [0, 0, 0, 0] and res['GA4 generate_lead'] == 0 and not code) if fail
               else (res['Lead'] == [1, 1, 1, 1] and res['GA4 generate_lead'] == 1 and res['Lead carries the code'])))
    res['PASS'] = ok
    return res


async def main():
    results = [await run('', 390), await run('en', 1366), await run('', 390, fail=True)]
    for r in results:
        print(json.dumps(r, ensure_ascii=False))
    sys.exit(0 if all(r['PASS'] for r in results) else 1)

asyncio.run(main())
