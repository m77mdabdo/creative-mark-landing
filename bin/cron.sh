#!/bin/bash
# Every-minute job for shared hosting: finish deploys, then run the Laravel scheduler.
APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
PHP_BIN="${PHP_BIN:-/opt/alt/php84/usr/bin/php}"
[ -x "$PHP_BIN" ] || PHP_BIN="$(command -v php)"
cd "$APP_DIR" || exit 1
"$PHP_BIN" artisan landing:after-deploy >> storage/logs/after-deploy.log 2>&1
"$PHP_BIN" artisan schedule:run >> /dev/null 2>&1
