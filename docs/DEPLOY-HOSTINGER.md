# Deploying to Hostinger (when you're ready)

> Nothing here has been run yet. Production deploy happens only when you decide.

## 1. Requirements
- PHP **8.4** (hPanel → Advanced → PHP Configuration). Extensions: pdo_mysql, mbstring, zip, xml, openssl, fileinfo.
- A MySQL database + user (hPanel → Databases → MySQL Databases).
- SSH access (hPanel → Advanced → SSH Access) — easiest way to run `artisan`.

## 2. Upload
```bash
ssh -p 65002 u123456789@YOUR_SERVER_IP
cd ~/domains/YOUR-DOMAIN
git clone https://github.com/m77mdabdo/creative-mark-landing.git
cd creative-mark-landing
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
```

## 3. Point the domain at `public/`
Shared hosting serves `public_html`. Replace it with a link to the app's `public` folder:
```bash
cd ~/domains/YOUR-DOMAIN
mv public_html public_html_old
ln -s creative-mark-landing/public public_html
```

## 4. `.env` for production
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://YOUR-DOMAIN
SESSION_SECURE_COOKIE=true
DB_DATABASE=u123456789_landing
DB_USERNAME=u123456789_landing
DB_PASSWORD=********
LANDING_WA_NUMBER=9665XXXXXXXX      # the real number
SHEETS_WEBHOOK_URL=...               # optional
SHEETS_WEBHOOK_SECRET=...            # optional
META_PIXEL_ID=... (and the others you use)
```
Then:
```bash
php artisan migrate --force
php artisan db:seed --force
php artisan landing:admin --email=you@company.com   # prints a generated password once
php artisan config:cache && php artisan route:cache && php artisan view:cache
chmod -R 775 storage bootstrap/cache
```

## 5. Cron (Google Sheet sync)
hPanel → Advanced → Cron Jobs → every minute:
```
/usr/bin/php /home/u123456789/domains/YOUR-DOMAIN/creative-mark-landing/artisan schedule:run >> /dev/null 2>&1
```

## 6. Updating later
```bash
cd ~/domains/YOUR-DOMAIN/creative-mark-landing
git pull && composer install --no-dev --optimize-autoloader
php artisan migrate --force && php artisan optimize
```

## 7. After deploy — check
- `https://YOUR-DOMAIN/up` → 200
- Submit one real booking from your phone; see it in `/admin` and (if configured) the Google Sheet.
- `.env` must NOT be reachable: `https://YOUR-DOMAIN/.env` → 404 (it lives outside `public/`).

## 8. Before a big ad campaign
- **Page cache:** hPanel → LiteSpeed Cache must be on. `public/.htaccess` already has `CacheLookup on`, and the app marks only
  `/`, `/en`, `/privacy` and `/en/privacy` as cacheable. Check: `curl -sI https://YOUR-DOMAIN/ | grep -i x-litespeed-cache` → `hit` on the 2nd request.
  After changing texts or pixels: `php artisan cache:clear` and purge LiteSpeed cache in hPanel.
- **Valve:** `LEADS_RATE_LIMIT_GLOBAL` (bookings per minute, default 3000). Set it near what the server saves per minute;
  above it visitors get "busy, retry in 5 s" and the page retries by itself. Then `php artisan config:cache`.
- **Server size:** bookings cost ≈ 23 ms PHP CPU each (measured on 2 vCPU). More cores = more bookings per second.
  See `docs/TEST-REPORT.md` §6.
- **Load scripts** (run against a staging copy, never production): `scripts/load/` — `wrk` page/booking load,
  `burst.py` (N people press "book" at once), `simulate_burst.py` (queue projection).

## 9. Live `.env` checklist (Hostinger)
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://YOUR-DOMAIN
LANDING_NOINDEX=false            # let Google index the page (robots.txt + sitemap.xml follow this)
LANDING_WA_NUMBER=966575270141
ADMIN_EMAIL=your@email           # then: php artisan landing:admin --email=... (prints or sets the password)
SHEETS_WEBHOOK_URL=...           # copy both lines from the Mac .env
SHEETS_WEBHOOK_SECRET=...
META_PIXEL_ID= / SNAP_PIXEL_ID= / TIKTOK_PIXEL_ID= / GOOGLE_ADS_ID= / GOOGLE_ADS_LABEL=
```
Booking notifications show new bookings only from `LANDING_ACTIVITY_SINCE` (set it to the launch day, YYYY-MM-DD).

## Ads, analytics and Search Console (all off until filled in)

Everything below is set from the dashboard (`/admin/pixels`) except the Meta access token, which stays in `.env`.

| What | Where to put it | Where to find it |
|---|---|---|
| Meta / TikTok / Snap / Google Ads IDs | `/admin/pixels` | each card on that page says where |
| GA4 Measurement ID (`G-…`) | `/admin/pixels` | GA4 → Admin → Data streams → Web stream |
| Search Console HTML tag | `/admin/pixels` (paste the whole `<meta …>` tag) | Search Console → Add property → URL prefix → HTML tag; then Verify and submit `sitemap.xml` |
| Meta Conversions API token | `.env` → `META_CAPI_TOKEN=` | Events Manager → the pixel → Settings → Conversions API → Generate access token |
| Meta test code (optional) | `.env` → `META_CAPI_TEST_CODE=` | Events Manager → Test events; remove it once events show there |

The platforms' scripts load only after the page has finished loading, so they do not slow it. The Conversions API
sends each booking from the server with the same event id as the browser pixel (Meta keeps one), retries every minute
(`leads:send-meta`, already in the scheduler) and never makes the booking wait.

Check on your computer: `python3 scripts/pixels_e2e.py` (app on `127.0.0.1:8099` with test IDs saved) checks every
event without contacting any platform.
