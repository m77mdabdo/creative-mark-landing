#!/bin/bash
# Creative Mark landing — run on this Mac with XAMPP MySQL. Double-click to start; close the window (or Ctrl+C) to stop.
export PATH="/opt/homebrew/bin:/usr/local/bin:/Applications/XAMPP/xamppfiles/bin:$PATH"
cd "$(dirname "$0")" || exit 1
MYSQL=/Applications/XAMPP/xamppfiles/bin/mysql
PORT=8010

pause() { echo; read -r -p "Press Enter to close…"; exit 1; }

php -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' || { echo "Needs PHP 8.4+ (brew install php). Found: $(php -v | sed -n 1p)"; pause; }

echo "1/5 Checking XAMPP MySQL…"
if ! "$MYSQL" -uroot -e "SELECT 1" >/dev/null 2>&1; then
  echo "   MySQL is not running. Open XAMPP (manager-osx) → Manage Servers → start MySQL Database, then run this again."; pause
fi
"$MYSQL" -uroot -e "CREATE DATABASE IF NOT EXISTS creative_mark_landing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" || pause

echo "2/5 Settings (.env)…"
[ -f .env ] || { cp .env.example .env; php artisan key:generate --force -q; echo "   created .env"; }
[ -d vendor ] || { echo "   installing packages…"; composer install --no-interaction || pause; }

echo "3/5 Database tables…"
php artisan migrate --force || pause
php artisan db:seed --force -q

echo "4/5 Dashboard admin…"
if ! php artisan tinker --execute='exit(App\Models\User::where("is_admin", true)->exists() ? 0 : 1);' >/dev/null 2>&1; then
  php artisan landing:admin
  echo "   ↑ save this password; you can reset it any time with: php artisan landing:admin"
fi

echo "5/5 Starting on http://localhost:$PORT  (dashboard: http://localhost:$PORT/admin)"
php artisan schedule:work >/dev/null 2>&1 &   # pushes new leads to the Google Sheet every minute (if configured)
SCHED=$!
trap 'kill $SCHED 2>/dev/null' EXIT
(sleep 2; open "http://localhost:$PORT") &
PHP_CLI_SERVER_WORKERS=4 php artisan serve --port=$PORT --no-reload
