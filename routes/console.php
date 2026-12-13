<?php

use Illuminate\Support\Facades\Schedule;

// Hostinger cron (every minute, one line):
//   cd /home/USER/domains/consult.creativemaark.com/public_html && php artisan landing:after-deploy; php artisan schedule:run
Schedule::command('leads:sync-sheet')->everyMinute()->withoutOverlapping(5);
