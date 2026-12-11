#!/bin/bash
# Runs the automated tests (uses an in-memory database: your real leads are never touched).
export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"
cd "$(dirname "$0")" || exit 1
php artisan test
read -r -p "Press Enter to close…"
