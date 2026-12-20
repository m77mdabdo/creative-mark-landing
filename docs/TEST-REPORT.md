# Test report — 2026-12-12

Build environment: Linux, **2 vCPU**, PHP 8.5 (OPcache on), nginx in front (same rules as `public/.htaccess`),
PostgreSQL 16 for load tests (the PHP build here has no MySQL driver; production uses MySQL), SQLite for the browser suite.
Every number below was measured on that machine unless it says **estimate** or **simulation**.

## 1. Form ↔ Google Sheet
- Every form question is a column, word for word, in the Google Sheet "Sales Tracker", the Raw Log and the Excel export:
  الاسم الكامل · اسم شركتك · البريد الإلكتروني · رقم الجوال (واتساب) · هل لديك شركة مسجلة حالياً؟ ·
  هل لديك شركة ثانية مستحوذ عليها أو شركة تابعة؟ · ناوي تبدأ فين؟ · النشاط
- `tests/Feature/FormSheetParityTest.php` reads the live form and fails if any question is missing from the sheet or export,
  and checks each answer lands under its own question.
- Google Sheet (creativedigitalmohamedabdo): `setup()` re-run with the new code (hash 568783c5…), title row verified, Dashboard 0 formula errors.
  Web app **not deployed and not linked** to the landing page (by request).

## 2. Automated tests — `php artisan test`
**55 passed (206 assertions).** New since last report: form/sheet parity, page view is session-free and cacheable,
token endpoint, protection valve answers "busy" + Retry-After, bad dashboard filters never crash.

## 3. Security — `scripts/security_probe.py` against production mode (APP_DEBUG=false)
**42/42 passed.** Headers (nosniff, frame, referrer, permissions, CSP), no X-Powered-By, cookies HttpOnly + SameSite,
page views set no cookies, CSRF enforced (missing / forged → 419), XSS and SQL text stored as plain data and shown escaped,
length / email / list / phone validation, bot-speed and honeypot, mass-assignment ignored, malformed JSON and 2 MB body → 4xx,
admin requires login, non-admin blocked, SQL injection in search, garbage and array-shaped filters (no 500),
login brute force → 429, per-IP limit holds even with a spoofed X-Forwarded-For, 404/405 without stack traces,
`.env`, `composer.json`, logs, `.git`, database file not reachable.
Static checks: no secrets in git history, `.env` not tracked, `.env.example` has APP_DEBUG=false, no raw SQL, `$fillable` on every model.

**Bugs found and fixed:** an invalid date or an array in the dashboard filters returned HTTP 500 (now ignored);
`X-Powered-By` leaked the PHP version; no CSP header; `.env.example` had debug on.

## 4. Speed and quality — Lighthouse 12
| | Performance | Accessibility | Best practices | SEO |
|---|---|---|---|---|
| Mobile, before | 73 | 96 | 100 | 69* |
| Mobile, after (3 runs) | 93 – 99 | 100 | 100 | 69* |
| Desktop, after | 100 | 100 | 100 | 69* |

\*SEO is 69 only because `LANDING_NOINDEX=true` while testing; with indexing allowed it scored **100**.
Mobile after: FCP 0.8–1.4 s, LCP 1.4–1.7 s, CLS 0.007. Fixes: fonts no longer block the first paint,
hero video starts after the page has loaded (poster shows at once; data-saver / 2G phones keep the poster),
two accessibility labels. Video quality unchanged (1080×1920 phone / 1920 desktop, verified playing).

Browser suite `scripts/e2e_browser.py`: **36/36 passed** (form, AR/EN, 9 screen widths, double-click, Arabic digits,
UTMs, offline queue, back-online on the same visit shows the success screen, server error, expired session).

## 5. One million bookings (`php artisan leads:stress`, 6 writers in parallel, PostgreSQL)
- 1,000,002 submissions → **980,016 rows** + 19,986 deliberate re-sends correctly answered with the existing booking.
- Distinct codes 980,016 · distinct client ids 980,016 · without rep 0 · split 490,008 / 490,008 · bad phone format 0. Table 507 MB.
- Rate ≈ 340 bookings/s overall. For this bulk run only, per-commit disk flush was off (the sandbox disk is slow);
  all HTTP tests below ran with it on.
- Dashboard at 980k rows: first page 38–46 ms, page 2,000 127 ms, filters 43–134 ms, search by phone / code / name 31–71 ms.
- Excel export of all 980,016 rows: **100.5 MB in 174 s, peak memory 24 MB**; zip valid; 980,016 data rows counted; new question headers.

## 6. Many people at the same moment
### Measured (HTTP, PostgreSQL, PHP 4 workers on 2 vCPU)
| | Old code | New code |
|---|---|---|
| Page view, PHP (c=50) | 80 /s, **1 session row written per view** | 110 /s, **no session, no DB write** |
| Page view from server cache (like Hostinger LiteSpeed / CDN) | — | **72,600 /s at 1,000 connections · 57,700 /s at 5,000** (p99 31 / 146 ms) |
| Bookings, c=50 and c=200 | rate-limit counter row collided under load (SQLite: 75 % failed) | **55–61 /s, 0 failed, 0 duplicates, even rep split** |

**Burst, measured:** 3,000 people press "book" within the same second, each using the page's real retry logic →
**3,000 / 3,000 saved, 0 lost, 0 duplicates, 0 server errors**; median wait 62 s, last one 127 s.

What changed to get there: page views no longer start a session (100k visitors ≠ 100k DB writes) and are cacheable;
form token fetched only when someone starts the form; rate-limit counters in files instead of one hot DB row;
round-robin to reps without a shared lock (rep saved in the same transaction as the lead);
Google push at most once every 15 s from web requests; a valve (LEADS_RATE_LIMIT_GLOBAL, default 3,000/min)
that answers "busy, retry in 5 s" instead of failing; the page retries 6 times with random spacing,
then keeps the booking in a queue and retries every 15 s; a "busy moment, keep this page open" message.

### 100,000 people — calculation and simulation
**Opening the page:** from the server cache this box served ~58k–73k pages/s, so 100k page HTML loads ≈ 2 s.
Bandwidth is the real limit: per visitor ≈ 6 KB HTML + 14 KB CSS/JS + 57–115 KB images, then the video
(5.4 MB phone / 6.4 MB desktop). 100k visitors ≈ 8–20 GB without video, **≈ 540–640 GB of video** →
the video must be served from a CDN for a campaign this size.

**Booking:** each booking costs ≈ 23 ms of PHP CPU here (≈ 43 per core per second). If 100,000 people press
"book" in the same second, no single server saves them instantly. Queue simulation (`scripts/load/simulate_burst.py`,
calibrated on the measured 3,000 burst: median 57 s vs 62 s measured; its tail is ~1.5× too optimistic):

| Server (bookings/s) | All 100k saved after | Saved in first 5 min | Needed the page to stay open / come back |
|---|---|---|---|
| this box, 57/s (measured) | ~74 min | 12,000 | 96 % |
| ~4 cores, 115/s (**estimate**) | ~36 min | 23,600 | 92 % |
| ~8 cores, 230/s (**estimate**) | ~17 min | 44,600 | 83 % |

Nothing is lost or doubled in any case (same clientId on every retry; DB unique keys), but a visitor who closes the
page before their turn is sent only when they open the page again. For campaigns that big: bigger server + CDN,
or spread the ads over time.

## Not tested here
- MySQL itself (no driver in this build) — the same tests run on XAMPP with `run-tests.command`.
- Hostinger's LiteSpeed cache (emulated with nginx using the same headers) — check `X-LiteSpeed-Cache: hit` after deploy.
- Real Google push (web app not deployed by request), real pixels, in-app browsers on real phones.

## Redesign launch test (20 Dec 2026)

Same box (2 CPU cores), nginx + PHP 8.5 FastCGI (8 workers), SQLite in WAL mode with `DB_TRANSACTION_MODE=IMMEDIATE`
(MySQL in production), sessions and cache in files. The redesigned form (name, phone, 2 yes/no, when they start, activity).

| Test | Result |
|---|---|
| Page from the server's page cache (like LiteSpeed), 1,000 / 5,000 connections | **48,561 / 45,206 pages/s** (p99 38 / 176 ms); English 42,074/s |
| Page through PHP (cache off) | 156 pages/s |
| Bookings, server limit (valve off), 20 → 800 at the same time | **106–110 bookings/s ≈ 6,400/min**, p50 68–76 ms; 0 server errors; 0 duplicate codes or clientIds; reps even (±1) |
| 1,000 press "book" in the same second (real page retry logic) | **1,000 / 1,000 saved**, 0 lost, 0 duplicates; median 8 s, last 19 s |
| 3,000 in the same second | **3,000 / 3,000 saved**, 0 lost, 0 duplicates; median 35 s, last 85 s |
| 5,000 in the same second | **5,000 / 5,000 saved**, 0 lost, 0 duplicates; median 65 s, last 122 s |
| 10,000 in the same second | **10,000 / 10,000 saved**, 0 lost, 0 duplicates; median 134 s, last 265 s; 3,183 sent by the page's own queue (page left open), valve answered "busy" 1,017 times |

Found and fixed during the test: none in the app. The first runs failed on SQLite only ("database is locked": SQLite's
default DEFERRED transactions under many writers); `DB_TRANSACTION_MODE` now selects IMMEDIATE for SQLite load tests.
MySQL (production) is not affected. Scripts: `scripts/load/burst.py`, `scripts/load/post_leads.lua`.
