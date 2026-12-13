#!/bin/bash
# Run after pulling an update: new database tables + fresh caches. Safe to run any time.
export PATH="/opt/homebrew/bin:/usr/local/bin:/Applications/XAMPP/xamppfiles/bin:$PATH"
cd "$(dirname "$0")" || exit 1
pause() { echo; read -r -p "Press Enter to close…"; exit "${1:-0}"; }

echo "Updating the landing page…"
php artisan migrate --force || { echo "Database update failed — is MySQL running in XAMPP?"; pause 1; }
php artisan optimize:clear -q
php artisan cache:clear -q
echo
echo "Done. The landing page and dashboard are up to date."
pause 0
