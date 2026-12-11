<?php

namespace App\Console\Commands;

use App\Services\SheetSync;
use Illuminate\Console\Command;

class SyncSheet extends Command
{
    protected $signature = 'leads:sync-sheet {--limit=2000}';

    protected $description = 'Push leads that are not in the Google Sheet yet';

    public function handle(SheetSync $sync): int
    {
        if (! $sync->enabled()) {
            $this->line('Sheet sync is off (SHEETS_WEBHOOK_URL / SHEETS_WEBHOOK_SECRET empty).');

            return self::SUCCESS;
        }
        $n = $sync->syncPending((int) $this->option('limit'));
        $this->info("Synced {$n} lead(s).");

        return self::SUCCESS;
    }
}
