"""
HTTP load test for POST /leads — real requests through the web server, CSRF, validation, DB.
Usage: python3 scripts/http_loadtest.py http://127.0.0.1:8010 TOTAL CONCURRENCY
The server must run with high limits for the test, e.g. LEADS_RATE_LIMIT_PER_IP=1000000 LEADS_RATE_LIMIT_GLOBAL=1000000.
Every lead uses company "LOADTEST" (remove later with: php artisan leads:stress --cleanup).
"""
import http.cookiejar, json, random, statistics, sys, threading, time, urllib.request, uuid
from concurrent.futures import ThreadPoolExecutor

BASE, TOTAL, CONC = sys.argv[1], int(sys.argv[2]), int(sys.argv[3])
local = threading.local()

def session():
    if not hasattr(local, 'op'):
        jar = http.cookiejar.CookieJar()
        local.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
        local.token = json.load(local.op.open(BASE + '/leads/token'))['token']
    return local.op, local.token

base = random.randint(10_000_000, 49_999_999)
def one(i):
    op, token = session()
    body = json.dumps({
        'clientId': str(uuid.uuid4()), 'name': f'HTTP {i}', 'company': 'LOADTEST', 'email': f'h{i}@example.com',
        'phone': f'05{(base + i) % 100_000_000:08d}', 'hasCo': 'no', 'sub': 'no', 'city': 'riyadh', 'act': 'tech',
        'site': '', 'fillMs': 5000, 'lang': 'ar', 'source': 'meta', 'utm_campaign': 'http-loadtest', 'device': 'mobile',
    }).encode()
    req = urllib.request.Request(BASE + '/leads', data=body, method='POST', headers={
        'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token})
    t = time.perf_counter()
    try:
        with op.open(req, timeout=60) as r:
            ok = json.load(r).get('ok') is True; code = r.status
    except urllib.error.HTTPError as e:
        ok, code = False, e.code
    except Exception as e:
        ok, code = False, type(e).__name__
    return ok, code, time.perf_counter() - t

t0 = time.perf_counter()
with ThreadPoolExecutor(CONC) as ex:
    res = list(ex.map(one, range(TOTAL)))
dt = time.perf_counter() - t0
lat = sorted(r[2] for r in res)
codes = {}
for r in res: codes[r[1]] = codes.get(r[1], 0) + 1
q = lambda p: lat[min(len(lat) - 1, int(len(lat) * p))] * 1000
print(json.dumps({
    'requests': TOTAL, 'concurrency': CONC, 'ok': sum(r[0] for r in res), 'status_codes': {str(k): v for k, v in codes.items()},
    'seconds': round(dt, 1), 'req_per_sec': round(TOTAL / dt, 1),
    'latency_ms': {'p50': round(q(.5)), 'p95': round(q(.95)), 'p99': round(q(.99)), 'max': round(lat[-1] * 1000)},
}, indent=1))
