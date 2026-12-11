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
