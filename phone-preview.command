#!/bin/bash
# Open the local landing page on your phone: the phone must be on the same Wi-Fi as this Mac.
# Runs a second copy of the local site on port 8011, reachable from your Wi-Fi only while this window is open.
export PATH="/opt/homebrew/bin:/usr/local/bin:/Applications/XAMPP/xamppfiles/bin:$PATH"
cd "$(dirname "$0")" || exit 1
PORT=8011

IP=""
for IF in en0 en1 en2; do IP=$(ipconfig getifaddr "$IF" 2>/dev/null) && [ -n "$IP" ] && break; done
if [ -z "$IP" ]; then
  echo "This Mac doesn't seem to be on Wi-Fi. Connect it, then run this again."
  read -r -p "Press Enter to close…"; exit 1
fi

echo
echo "  On your phone (same Wi-Fi), open:"
echo
echo "      http://$IP:$PORT/v2"
echo
echo "  If macOS asks whether php may accept incoming connections, choose Allow."
echo "  Close this window to stop sharing."
echo
php artisan serve --host=0.0.0.0 --port=$PORT --no-reload
