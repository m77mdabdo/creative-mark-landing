"""N visitors press "book" at the same instant. Each one behaves exactly like landing.js:
token on first focus → POST (15 s timeout) → on 419 refresh and repost → on 'busy' wait Retry-After,
otherwise back off 1,2,4,8,16 s × random 0.6–1.4 → after 6 tries the booking waits in the page queue,
which retries every 30 s while the page is open. Same clientId on every retry.
The payload is the redesigned form (name, phone, two yes/no answers, when they start, activity, notification choice).
Usage: python3 burst.py http://127.0.0.1:8080 3000 [spread_seconds]"""
import asyncio, aiohttp, random, sys, time, uuid, json, statistics

BASE, N = sys.argv[1], int(sys.argv[2]); SPREAD = float(sys.argv[3]) if len(sys.argv) > 3 else 1.0
T0 = time.monotonic(); stats = {'first_try': 0, 'retried': 0, 'queued_then_saved': 0, 'lost': 0, 'busy_answers': 0, 'errors': 0, 'r419': 0}
done_at, codes = [], []

async def visitor(conn, k):
    await asyncio.sleep(random.random() * SPREAD)
    jar = aiohttp.CookieJar(unsafe=True)
    async with aiohttp.ClientSession(connector=conn, connector_owner=False, cookie_jar=jar) as s:
        tok = ''
        async def token():
            nonlocal tok
            try:
                async with s.get(BASE + '/leads/token', timeout=aiohttp.ClientTimeout(total=15)) as r:
                    tok = (await r.json()).get('token', tok)
            except Exception: pass
        payload = {'name': 'Burst Test', 'phone': '+9665%08d' % random.randint(0, 99999999), 'hasCo': 'yes', 'sub': 'no',
                   'start': random.choice(['now', 'month', 'quarter', 'exploring']), 'act': 'trade', 'showName': False,
                   'lang': 'ar', 'source': 'meta', 'fillMs': 20000, 'clientId': str(uuid.uuid4()), 'site': ''}
        async def post():
            async with s.post(BASE + '/leads', json=payload, timeout=aiohttp.ClientTimeout(total=15),
                              headers={'Accept': 'application/json', 'X-CSRF-TOKEN': tok}) as r:
                j = {}
                try: j = await r.json(content_type=None)
                except Exception: pass
                return r.status, j, int(r.headers.get('Retry-After', 0) or 0)
        async def send(tries):
            for i in range(tries):
                wait = 0
                try:
                    if not tok: await token()
                    st, j, ra = await post()
                    if st == 419:
                        stats['r419'] += 1; await token(); st, j, ra = await post()
                    if j.get('ok'): return j, i
                    if j.get('error') in ('invalid', 'too_fast'): return j, i
                    if st == 429 and j.get('error') == 'busy': stats['busy_answers'] += 1
                    wait = ra * 1000
                except Exception:
                    stats['errors'] += 1
                if i < tries - 1:
                    await asyncio.sleep(max(wait, 1000 * 2 ** i) * (0.6 + random.random() * 0.8) / 1000)
            return {'ok': False}, tries
        await token()                       # focus on the form
        j, i = await send(6)
        if j.get('ok'):
            stats['first_try' if i == 0 else 'retried'] += 1
        else:
            for _ in range(20):             # page stays open: queue flush every 30 s, one try each
                await asyncio.sleep(30)
                j, _i = await send(1)
                if j.get('ok'): stats['queued_then_saved'] += 1; break
            else:
                stats['lost'] += 1; return
        done_at.append(time.monotonic() - T0); codes.append(j['id'])

async def main():
    conn = aiohttp.TCPConnector(limit=0, force_close=False)
    await asyncio.gather(*(visitor(conn, k) for k in range(N)))
    await conn.close()
    d = sorted(done_at)
    print(json.dumps({'visitors': N, **stats, 'saved': len(codes), 'distinct_codes': len(set(codes)),
        'all_saved_after_s': round(d[-1], 1) if d else None, 'median_wait_s': round(statistics.median(d), 1) if d else None,
        'p90_wait_s': round(d[int(len(d) * .9) - 1], 1) if d else None}, ensure_ascii=False, indent=1))
asyncio.run(main())
