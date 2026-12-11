# Creative Mark — Landing Page «احجز استشارتك»

Ads landing page for Saudi company formation (100% foreign ownership in 25 days), built with **Laravel 12** + Blade + plain CSS/JS (no build step — uploads to Hostinger as-is, loads fast in Instagram / Snap / TikTok in-app browsers).

Every booking is saved in **MySQL first** (the visitor sees «تم حجز استشارتك» only after the save succeeds), then pushed to a **Google Sheet** in the background, and can be downloaded as **Excel (.xlsx)** from the dashboard at any time.

## What's inside

| Part | Where |
|---|---|
| Landing page (AR/EN, RTL/LTR, video hero, form, journey, reviews, WhatsApp green buttons) | `resources/views/landing.blade.php`, `public/assets/landing.css`, `public/assets/landing.js` |
| Booking endpoint `POST /leads` | `LeadController`, `StoreLeadRequest`, `LeadService` |
| Phone rules (05…, 5…, 00…, +…, Arabic-Indic digits) | `app/Support/PhoneNormalizer.php` (same rules in JS) |
| Dashboard `/admin` — list, filter, status / rep / notes, reps round-robin | `app/Http/Controllers/Admin/*`, `resources/views/admin/*` |
| Excel export (streaming, up to Excel's 1,048,575 rows) | `app/Support/XlsxWriter.php`, `LeadExporter`, `php artisan leads:export` |
| Google Sheet sync | `app/Services/SheetSync.php`, `google-apps-script/Code.gs`, `docs/GOOGLE-SHEET.md` |
| Ad pixels (Meta, TikTok, Snap, Google Ads) — Lead fires once, only after the server saved | `resources/views/partials/pixels.blade.php`, `trackLead()` in `landing.js` |
| Privacy policy page | `/privacy` |

## Run it on the Mac (XAMPP)

1. Start **MySQL** from XAMPP (manager-osx → Manage Servers).
2. Double-click **`start-landing.command`**. It creates the `creative_mark_landing` database, `.env`, tables, two placeholder reps, an admin account (prints the password once), then opens **http://localhost:8010**. Dashboard: **http://localhost:8010/admin**.

Needs PHP 8.4+ (Homebrew) and Composer.

## Settings (`.env`)

| Key | What |
|---|---|
| `LANDING_WA_NUMBER` | Official WhatsApp number, digits only. **`966500000000` is a placeholder.** |
| `SHEETS_WEBHOOK_URL`, `SHEETS_WEBHOOK_SECRET` | Google Sheet sync (empty = off) |
| `META_PIXEL_ID`, `TIKTOK_PIXEL_ID`, `SNAP_PIXEL_ID`, `GOOGLE_ADS_ID`, `GOOGLE_ADS_LEAD_LABEL` | Pixels (empty = not loaded) |
| `SOCIAL_*` | Footer links (empty = icon hidden) |
| `LEADS_NOTIFY_EMAIL` | Email per new lead (optional) |
| `LEADS_RATE_LIMIT_PER_IP`, `LEADS_RATE_LIMIT_GLOBAL` | Form limits per minute (10 / 600) |

Page content that needs business sign-off (companies count, reviews) lives in `config/landing_content.php`.

## Protection against lost / fake leads

- CSRF token on the form (auto-refreshed if the page stayed open and the session expired).
- Honeypot field + minimum 3 s fill time (checked on the server, not only in the browser).
- Server-side validation of every field; unknown values rejected; length limits.
- `clientId` idempotency: a retried request returns the same request number, never a second row.
- Same phone within 60 s → same row (double click / two tabs). Same phone within 24 h → saved and flagged «مكرر».
- Per-IP and global rate limits.
- Offline / server error → request kept in the browser and resent automatically; WhatsApp link shown meanwhile.
- Excel cells are written as text: `+966…` stays as-is, `=HYPERLINK(...)` can't run. Same in the Google Sheet.
- Dashboard: admin-only (Gate), login throttled, `noindex`, only status / rep / notes are editable (mass-assignment safe).

## Tests

```bash
php artisan test                                                     # unit + feature (in-memory DB)
python3 scripts/e2e_browser.py http://127.0.0.1:8010 database.sqlite # real browser, spec B-series
php artisan leads:stress 1000000                                     # 1M bookings through LeadService (LOADTEST rows)
php artisan leads:stress --cleanup                                   # remove LOADTEST rows
python3 scripts/http_loadtest.py http://127.0.0.1:8010 20000 50      # HTTP load (raise LEADS_RATE_LIMIT_* first)
```
Results of the last run: `docs/TEST-REPORT.md`.

## Deploy

See `docs/DEPLOY-HOSTINGER.md`.

## Before the ads go live (from the spec)

- [ ] Real WhatsApp number in `LANDING_WA_NUMBER`
- [ ] «+500» vs «+1000» — one number (`config/landing_content.php`)
- [ ] «15,000 ريال … بدون رسوم مخفية» — does it include government fees?
- [ ] «25 يوم» — guaranteed or average?
- [ ] Exact licence wording («مرخصة من وزارة الاستثمار»)
- [x] Hero video replaced with a 4K Pexels clip (free commercial licence, see public/img/CREDITS.md); swap in own footage later if wanted
- [ ] Real client reviews with consent, then `reviews_are_samples => false`
- [ ] Egyptian vs Modern Standard Arabic wording
- [ ] Original logo file (currently drawn in code)
- [ ] Social links, notification email, pixels, Google Sheet
