"""Open N real browser-like sessions on the landing page and save (cookie, csrf token) pairs for wrk.
Usage: python3 make_sessions.py http://127.0.0.1:8080 200 > sessions.txt"""
import sys, re, json, urllib.request, http.cookiejar
base, n = sys.argv[1], int(sys.argv[2])
for _ in range(n):
    jar = http.cookiejar.CookieJar()
    op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
    html = op.open(base + '/').read().decode()
    m = re.search(r'name="csrf-token" content="([^"]+)"', html)
    tok = m.group(1) if m else json.loads(op.open(base + '/leads/token').read())['token']
    cookie = '; '.join(f'{c.name}={c.value}' for c in jar)
    print(cookie + '\t' + tok)
