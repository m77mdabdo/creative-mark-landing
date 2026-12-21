<?php

use Illuminate\Support\Facades\Schedule;

// Hostinger cron (every minute; hPanel limits the command to 255 chars):
//   /bin/bash /home/USER/domains/consult.creativemaark.com/public_html/bin/cron.sh
Schedule::command('leads:sync-sheet')->everyMinute()->withoutOverlapping(5);
Schedule::command('leads:send-meta')->everyMinute()->withoutOverlapping(5);
