#!/bin/bash
# Connect the landing page to the Google Sheet.
# 1) In Apps Script run showSecret, then copy the line  SHEETS_WEBHOOK_SECRET=…  from the execution log.
# 2) Double-click this file. It reads the secret from your clipboard, saves it in .env and sends all saved bookings to the sheet.
export PATH="/opt/homebrew/bin:/usr/local/bin:/Applications/XAMPP/xamppfiles/bin:$PATH"
cd "$(dirname "$0")" || exit 1
pause() { echo; read -r -p "Press Enter to close…"; exit "${1:-0}"; }

SECRET=$(pbpaste | grep -oE '[a-f0-9]{64}' | sed -n 1p)
[ -n "$SECRET" ] || { echo "No secret found in the clipboard. Copy the SHEETS_WEBHOOK_SECRET=… line from the Apps Script log first."; pause 1; }
grep -q '^SHEETS_WEBHOOK_URL=https://script.google.com/' .env || { echo "SHEETS_WEBHOOK_URL is missing in .env (the web app /exec link)."; pause 1; }

if grep -q '^SHEETS_WEBHOOK_SECRET=' .env; then
  sed -i '' "s/^SHEETS_WEBHOOK_SECRET=.*/SHEETS_WEBHOOK_SECRET=$SECRET/" .env
else
  echo "SHEETS_WEBHOOK_SECRET=$SECRET" >> .env
fi
printf '' | pbcopy   # clear the clipboard
echo "Secret saved in .env (clipboard cleared)."

php artisan config:clear -q
echo "Sending saved bookings to the Google Sheet…"
php artisan leads:sync-sheet || pause 1
echo
echo "Done. New bookings go to the sheet automatically while start-landing.command is running."
pause 0
