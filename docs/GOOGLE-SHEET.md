# Google Sheet sync (optional)

The database (MySQL) is the source of truth. Every lead is saved there first; the visitor sees "تم حجز استشارتك" only after that.
Then `leads:sync-sheet` (every minute via the scheduler, and right after each booking) pushes rows that are not in the sheet yet.
A row is marked synced only when Apps Script returns its code, so if Google is down nothing is lost — it is retried next minute.

1. Create a Google Sheet on the company account (not a personal one), e.g. «Creative Mark — Landing Leads».
2. Extensions → Apps Script → paste `google-apps-script/Code.gs`.
3. Project Settings → Script properties → `SECRET` = a long random string (e.g. `php -r 'echo bin2hex(random_bytes(24));'`).
4. Run `setup()` once, accept permissions.
5. Deploy → New deployment → Web app → Execute as **Me**, Who has access **Anyone** → copy the `/exec` URL.
6. In `.env`: `SHEETS_WEBHOOK_URL=<exec url>` and `SHEETS_WEBHOOK_SECRET=<same secret>` → `php artisan config:clear`.
7. Test: `php artisan leads:sync-sheet` → `Synced N lead(s).`

**Limits:** a Google Sheet holds 10 million cells. With 26 columns that is ~380k rows. For bigger volumes use the dashboard's **تنزيل Excel** (streams up to Excel's 1,048,575-row limit) or `php artisan leads:export`.
After any change to Code.gs: Deploy → Manage deployments → Edit → New version (URL stays the same).
