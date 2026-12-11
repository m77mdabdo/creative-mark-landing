# Test report — 2026-12-11

Environment for these runs: 2-core Linux container, PHP 8.5, **SQLite** (WAL), PHP built-in server with 8 workers.
Production runs on **MySQL** (XAMPP / Hostinger); the code path is the same, MySQL handles concurrent writes better than SQLite, so these numbers are a floor, not a ceiling.

## 1. Automated tests — `php artisan test`
**44 passed, 141 assertions.** Covers: phone rules (14 cases incl. Arabic-Indic digits, Saudi landlines), validation errors mapped to form fields, honeypot, <3 s submissions, clientId replay, double click, 24 h duplicate flag, round-robin, formula text, emoji, rate limit, CSRF on route, admin auth / non-admin 403 / login throttle, XSS escaping in dashboard, mass-assignment protection, xlsx export (text phone, no formulas, valid XML), reps, admin command, Google Sheet sync (confirmed codes only, Google down, wrong secret, disabled).

## 2. Real browser — `scripts/e2e_browser.py` (Chromium)
**35 / 35 checks passed**, run twice on the empty DB and once on the 1M-row DB:
no horizontal scroll at 360/375/390/430/768/1024/1280/1440/1920 px · WhatsApp buttons `#25D366` and pointing to `LANDING_WA_NUMBER` · 14 journey cards · empty submit → 8 red fields, focus on name, **no request sent** · landline + bad email rejected · valid submit → «تم حجز استشارتك» only after the server answered · **5 fast clicks → 1 row** · Arabic digits saved as `+9665…` · request number on screen = DB · WhatsApp message carries name/company/number · English switch (LTR) stores `lang=en` · UTM + `fbclid` survive a page change · **offline → no fake success, request queued, delivered after reconnect** · server 500 → no success · expired session (419) → token refreshed, booking saved · no JavaScript errors.

## 3. One million bookings — `php artisan leads:stress`
Every booking goes through the real `LeadService` (idempotency check, 60 s same-phone guard, 24 h duplicate check, round-robin with row lock, unique request number, insert) — one transaction each.

| Metric | Result |
|---|---|
| Rows in DB after the run | **1,000,017** (+20,030 from the HTTP test = 1,020,047) |
| Throughput | **771 bookings/s** average (≈ 2.8 million / hour), memory flat at 28 MB |
| Same-phone repeats inside 60 s | 20,401 merged into the first row (by design: double-click guard) |
| Same phone again later | 19,201 saved and flagged «مكرر» |
| Distinct request numbers / client ids | 1,000,017 / 1,000,017 — **no collisions** |
| Invalid phone formats stored | **0** |
| Leads without a rep | **0** |
| Round-robin (2 reps) | 499,802 / 499,801 — off by 1 |

## 4. HTTP load — `scripts/http_loadtest.py` (on the 1M-row DB)
20,000 real `POST /leads` (CSRF token, JSON, validation, DB), 25 concurrent clients:

| Metric | Result |
|---|---|
| Succeeded | **20,000 / 20,000** (100 %), no 5xx |
| Throughput | 83.7 req/s (≈ 300k / hour) on 2 cores + SQLite |
| Latency | p50 292 ms · p95 357 ms · p99 404 ms · max 612 ms |

Also verified: with the default limits (10/min per IP) the same test got **HTTP 429 after 10 bookings per minute** — the flood protection works. `/leads/token` is limited to 30/min per IP.

## 5. Dashboard with 1,020,047 rows

| Page | Time |
|---|---|
| `/admin/leads` (first page + stats) | 0.69 s (stats cached 60 s afterwards) |
| page 2,000 | 0.19 s |
| filter status + source | 0.02 s |
| search by phone `0551234567` | 0.01 s (normalised → indexed exact match) |
| search by request number | 0.01 s |
| city + date range | 0.73 s |
| duplicates only | 0.02 s |

## 6. Excel export of all 1,020,047 rows
`php artisan leads:export` → **102 MB .xlsx in 128 s, peak memory 42 MB**. 1,020,048 rows (header + data) counted in the file; opens in openpyxl and LibreOffice; phone stays `+966…` text; sheet is right-to-left with a frozen header.
For exports above ~200k rows use the command (a browser request may hit the host's time limit).

## Not tested here (need your machine / accounts)
- MySQL on XAMPP (driver not available in the build environment) — run `start-landing.command`, then `php artisan test` and one booking.
- Real Google Sheet (needs your Apps Script URL + secret) — `php artisan leads:sync-sheet`.
- Real pixels (need IDs) — Events Manager → Test events.
- In-app browsers (Instagram / Snap / TikTok) on real phones — spec section C.
