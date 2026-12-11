<?php

use Illuminate\Support\Facades\Schedule;

// Hostinger cron (every minute): php /home/USER/domains/DOMAIN/creative-mark-landing/artisan schedule:run
Schedule::command('leads:sync-sheet')->everyMinute()->withoutOverlapping(5);
