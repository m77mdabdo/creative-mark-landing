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
        $left = \App\Models\Lead::whereNull('sheet_synced_at')->count();
        if ($left > 0) {
            $this->warn("{$left} lead(s) still waiting. If this stays, check the URL/secret and storage/logs (they are kept and retried every minute).");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
