# Google Sheet — "Creative Mark | Landing Leads & Sales"

Built to match the sales team's existing Meta-leads workbook (Dashboard / Sales Tracker / Sales Team + raw tab), in Creative Mark black & gold.

| Tab | What it is |
|---|---|
| **Dashboard** | Live formulas: Total / Today / Hot / Interested / Won / Unassigned cards, Lead quality, Market (from phone code), Ad source, City, Activity, Sales pipeline (9 statuses), Sales team performance (assigned, contacted, interested, won, contact %, interest %, avg score), 4 charts, and the scoring rules. |
| **Sales Tracker** | One row per booking. Landing fills: Lead ID, Created, Name, Phone, WhatsApp link, Market, Email, Company, Registered Co., Subsidiary, City, Activity, Score, Quality, Source, Campaign, Ad, Duplicate?, Page Lang. Sales fill: **Assigned To** (dropdown), **Sales Status** (dropdown), **Sales Notes**. *Status Updated* is stamped automatically when the status changes. |
| **Sales Team** | Names (col A) feed the Assigned To dropdown and the automatic round-robin (only ticked *Active* members get new leads). |
| **Raw Log** | Every field the landing page captured (UTMs, click id, page URL, referrer, device, user agent). |

**Lead score (0–100)** — computed in Laravel (`app/Support/LeadScore.php`): base 20 · registered company +25 · other/subsidiary company +15 · specific city +15 (undecided +5) · specific activity +10 (other +5) · Saudi number +15 (other +5). Hot ≥ 70 · Warm 45–69 · Cold < 45.

## How data flows
Laravel saves every booking in MySQL first (the visitor sees «تم حجز استشارتك» only after that). `leads:sync-sheet` (scheduler, every minute + right after each booking) pushes rows that aren't in the sheet yet. A lead is marked synced only when the sheet confirms its Lead ID, so nothing is lost if Google is down, and retries never create duplicates.

## Setup (once)
1. Sheet → Extensions → Apps Script → paste `google-apps-script/Code.gs` → Save.
2. Run **setup** → Review permissions → Advanced → Go to project → Allow. It builds all tabs and creates the shared secret inside your Google account; the execution log prints `SHEETS_WEBHOOK_SECRET=…`.
3. Deploy → New deployment → **Web app** → Execute as **Me** · Who has access **Anyone** → copy the `/exec` URL.
4. In the landing `.env`: `SHEETS_WEBHOOK_URL=<exec url>` and the `SHEETS_WEBHOOK_SECRET=…` line from step 2 → `php artisan config:clear`.
5. Test: `php artisan leads:sync-sheet` → `Synced N lead(s).`

Re-running `setup` is safe: it rebuilds the Dashboard and formatting and never touches lead rows or the secret.
After any code change: Deploy → Manage deployments → Edit → Version: **New version** (URL stays the same).

**Limit:** a Google Sheet holds 10 million cells (~380k leads across these tabs). For bigger exports use the dashboard's «تنزيل Excel» or `php artisan leads:export`.


## Connecting (one time)
1. Apps Script → Deploy → New deployment → Web app · Execute as **Me** · Access **Anyone** → put the `/exec` link in `.env` as `SHEETS_WEBHOOK_URL`.
2. Apps Script → run `showSecret` → copy the `SHEETS_WEBHOOK_SECRET=…` line from the execution log.
3. Double-click `connect-google-sheet.command`: it reads the secret from the clipboard, saves it in `.env`, clears the clipboard
   and sends every saved booking to the sheet. (On Hostinger: put both lines in `.env`, then `php artisan config:cache`.)

## Redesigned form (December 2026)

The new form asks "ناوي تبدأ إمتى؟" and no longer asks for company, email or city.

- Sales Tracker: a new last column **ناوي تبدأ إمتى؟** (`Start`). It is added by itself, with its title, the first time a lead needs it; no other column moves. Company, Email and City stay empty for leads from the new form.
- Raw Log: two new last columns, **ناوي تبدأ إمتى؟** and **يظهر اسمه في الإشعارات؟**. The header row is rewritten once to include them.
- To switch the sheet over: Apps Script → replace the code with the new `google-apps-script/Code.gs` → Save → Deploy → Manage deployments → Edit → Version: **New version**. The URL and the secret stay the same; there is no need to run `setup()` again.
