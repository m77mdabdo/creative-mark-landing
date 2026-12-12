#!/bin/bash
# New dashboard password for the admin account (shown once, in this window only).
export PATH="/opt/homebrew/bin:/usr/local/bin:/Applications/XAMPP/xamppfiles/bin:$PATH"
cd "$(dirname "$0")" || exit 1
echo "Dashboard: http://localhost:8010/admin"
php artisan landing:admin
echo
echo "Save this password now; it is not stored anywhere readable. Run this file again any time to get a new one."
echo
read -r -p "Press Enter to close…"
