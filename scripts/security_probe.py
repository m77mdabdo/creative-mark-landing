"""Black-box security probes against a running landing page (production mode).
Usage: python3 scripts/security_probe.py http://127.0.0.1:8020 admin@email 'password' plain@email 'password'
"""
import re, sys, time, uuid, random, json, http.cookiejar, urllib.request, urllib.parse, urllib.error

BASE, ADMIN, APASS, PLAIN, PPASS = sys.argv[1:6]
results = []

def check(name, ok, detail=''):
    results.append((ok, name, detail))
    print(('PASS ' if ok else 'FAIL ') + name + (f'  [{detail}]' if detail else ''))

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None

def client():
    jar = http.cookiejar.CookieJar()
    op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), NoRedirect)
    return op, jar

def req(op, method, path, data=None, headers=None, raw=None):
    h = {'Accept': 'text/html'}; h.update(headers or {})
    body = None
    if raw is not None: body = raw
    elif data is not None:
        if h.get('Content-Type') == 'application/json': body = json.dumps(data).encode()
        else: body = urllib.parse.urlencode(data).encode(); h.setdefault('Content-Type', 'application/x-www-form-urlencoded')
    r = urllib.request.Request(BASE + path, data=body, method=method, headers=h)
    try:
        res = op.open(r, timeout=30); return res.status, dict(res.headers), res.read().decode('utf-8', 'replace')
    except urllib.error.HTTPError as e:
        return e.code, dict(e.headers), e.read().decode('utf-8', 'replace')

def token(op):
    s, h, b = req(op, 'GET', '/leads/token', headers={'Accept': 'application/json'})
    return json.loads(b).get('token', '') if s == 200 else ''

def lead(**over):
    d = {'name': 'Security Test', 'company': 'SECTEST', 'email': 'sec@example.com', 'phone': '+9665' + str(random.randint(10000000, 99999999)),
         'hasCo': 'no', 'sub': 'no', 'city': 'riyadh', 'act': 'tech', 'lang': 'ar', 'fillMs': 9000, 'clientId': str(uuid.uuid4()), 'site': ''}
    d.update(over); return d

def post_lead(op, tok, data, ip=None):
    h = {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tok}
    if ip: h['X-Forwarded-For'] = ip
    return req(op, 'POST', '/leads', data, h)

# 1. headers
op, jar = client()
s, h, b = req(op, 'GET', '/')
for k in ['X-Content-Type-Options', 'X-Frame-Options', 'Referrer-Policy', 'Permissions-Policy', 'Content-Security-Policy']:
    check(f'header {k}', k in h, h.get(k, 'missing'))
check('no X-Powered-By leak', 'X-Powered-By' not in h, h.get('X-Powered-By', ''))
page_cookies = urllib.request.urlopen(BASE + '/').headers.get_all('Set-Cookie') or []
check('page view sets no cookies (cache-safe)', page_cookies == [], len(page_cookies))
raw_cookies = urllib.request.urlopen(BASE + '/leads/token').headers.get_all('Set-Cookie') or []
sess = [c for c in raw_cookies if 'session=' in c]
check('session cookie HttpOnly + SameSite', bool(sess) and 'httponly' in sess[0].lower() and 'samesite' in sess[0].lower())

# 2. CSRF
op2, _ = client(); req(op2, 'GET', '/leads/token')
s, h, b = req(op2, 'POST', '/leads', lead(), {'Content-Type': 'application/json', 'Accept': 'application/json'})
check('POST /leads without CSRF token is refused', s == 419, s)
s, h, b = req(op2, 'POST', '/leads', lead(), {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': 'forged'})
check('forged CSRF token is refused', s == 419, s)

# 3. validation / injection payloads are stored as data, never executed
tok = token(op)
xss = '<script>alert(1)</script>"><img src=x onerror=alert(2)>'
s, h, b = post_lead(op, tok, lead(name=xss[:80], company="Robert'); DROP TABLE leads;--"))
check('XSS/SQL text in fields accepted as plain data', s == 200 and '"ok":true' in b, s)
code = json.loads(b).get('id') if s == 200 else ''
s, h, b = post_lead(op, tok, lead(name='A' * 500))
check('over-long name rejected (422)', s == 422, s)
s, h, b = post_lead(op, tok, lead(email='not-an-email'))
check('bad email rejected (422)', s == 422, s)
s, h, b = post_lead(op, tok, lead(city='../../etc/passwd'))
check('value outside the list rejected (422)', s == 422, s)
s, h, b = post_lead(op, tok, lead(phone='12'))
check('bad phone rejected (422)', s == 422, s)
s, h, b = post_lead(op, tok, lead(fillMs=200))
check('bot-speed submit rejected', s == 422 and 'too_fast' in b, s)
s, h, b = post_lead(op, tok, lead(site='http://spam.example'))
check('honeypot filled: answers ok, saves nothing', s == 200 and 'ignored' in b, b[:60])

# 4. mass assignment
s, h, b = post_lead(op, tok, lead(status='won', rep_id=999, is_duplicate=False, code='HACKED', sheet_synced_at='2020-01-01', notes='x'))
mass_code = json.loads(b).get('id') if s == 200 else ''
check('extra fields (status, rep_id, code…) ignored', s == 200 and mass_code != 'HACKED', mass_code)

# 5. broken JSON / huge body
s, h, b = req(op, 'POST', '/leads', raw=b'{"nm":', headers={'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tok})
check('malformed JSON → 4xx, no crash', 400 <= s < 500, s)
s, h, b = req(op, 'POST', '/leads', raw=json.dumps(lead(name='x' * 2_000_000)).encode(), headers={'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tok})
check('2 MB body → 4xx, no crash', 400 <= s < 500, s)

# 6. admin access control
op3, _ = client()
s, h, b = req(op3, 'GET', '/admin/leads')
check('admin dashboard needs login (redirect)', s in (302, 303) and '/admin/login' in h.get('Location', ''), s)
s, h, b = req(op3, 'GET', '/admin/leads/export')
check('export needs login', s in (302, 303), s)
def login(op, email, pw):
    s, h, b = req(op, 'GET', '/admin/login')
    t = re.search(r'name="_token" value="([^"]+)"', b).group(1)
    return req(op, 'POST', '/admin/login', {'_token': t, 'email': email, 'password': pw})
op4, _ = client(); login(op4, PLAIN, PPASS)
s, h, b = req(op4, 'GET', '/admin/leads')
check('non-admin account cannot reach the dashboard', s == 403 or (s in (302, 303) and '/admin/login' in h.get('Location', '')), s)
s, h, b = req(op4, 'GET', '/admin/leads/export')
check('non-admin cannot export', s == 403 or (s in (302, 303) and '/admin/login' in h.get('Location', '')), s)

op5, _ = client(); s, h, b = login(op5, ADMIN, APASS)
check('admin login works', s in (302, 303), s)
s, h, b = req(op5, 'GET', '/admin/leads?q=' + urllib.parse.quote("' OR 1=1 --"))
check('SQL injection in dashboard search → 200, no SQL error', s == 200 and 'SQLSTATE' not in b, s)
s, h, b = req(op5, 'GET', '/admin/leads?q=' + urllib.parse.quote(code))
check('XSS payload shown escaped in dashboard', '<script>alert(1)</script>' not in b and '&lt;script&gt;' in b, code)
check('admin page sends no-store + noindex', 'no-store' in h.get('Cache-Control', '') and 'noindex' in h.get('X-Robots-Tag', ''), h.get('Cache-Control'))
s, h, b = req(op5, 'GET', '/admin/leads?q=' + urllib.parse.quote(mass_code))
check('mass-assigned status did not stick (still new)', 'جديد' in b and 'HACKED' not in b)
s, h, b = req(op5, 'GET', '/admin/leads?status=' + urllib.parse.quote("won' OR '1'='1") + '&from=2026-13-45&source=<x>')
check('garbage filters (bad date, injection) → handled, no 500', s == 200 and 'SQLSTATE' not in b, s)
s, h, b = req(op5, 'GET', '/admin/leads?status[]=won&from[]=x')
check('array-shaped filters → handled, no 500', s == 200, s)

# 7. login brute force
op6, _ = client(); codes = []
for i in range(8):
    s, h, b = login(op6, ADMIN, 'wrong-' + str(i)); codes.append(s)
s, h, b = login(op6, ADMIN, 'wrong-final')
check('login brute force throttled (429)', s == 429 or 429 in codes, codes[-3:] + [s])

# 8. rate limit, and X-Forwarded-For spoof cannot bypass it (wait for a fresh 1-minute window first)
time.sleep(61)
op7, _ = client(); t7 = token(op7); statuses = []
for i in range(14):
    s, h, b = post_lead(op7, t7, lead(), ip=f'10.0.{i}.{i}'); statuses.append(s)
check('per-IP limit: first 10 pass, then 429 even with spoofed X-Forwarded-For', statuses[:10].count(200) == 10 and set(statuses[10:]) == {429}, statuses)

# 9. errors and files never leak
s, h, b = req(op, 'GET', '/this-page-does-not-exist')
check('404 page has no stack trace', s == 404 and 'Stack trace' not in b and 'vendor/laravel' not in b, s)
for p in ['/.env', '/../.env', '/composer.json', '/storage/logs/laravel.log', '/.git/config', '/database/database.sqlite', '/index.php/../.env']:
    s, h, b = req(op, 'GET', p)
    check(f'{p} not exposed', s in (403, 404) or 'APP_KEY' not in b and '[core]' not in b and 'require' not in b, s)
s, h, b = req(op, 'GET', '/leads')
check('GET /leads (wrong method) → 405 without trace', s == 405 and 'Stack trace' not in b, s)

ok = sum(1 for r in results if r[0]); print(f'\n{ok}/{len(results)} security checks passed')
sys.exit(0 if ok == len(results) else 1)
