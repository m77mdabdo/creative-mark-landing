<?php

namespace App\Console\Commands;

use App\Services\MetaConversions;
use Illuminate\Console\Command;

class SendMetaConversions extends Command
{
    protected $signature = 'leads:send-meta {--limit=500}';

    protected $description = 'Send bookings Meta has not confirmed yet to the Meta Conversions API';

    public function handle(MetaConversions $meta): int
    {
        if (! $meta->enabled()) {
            $this->line('Meta Conversions API is off (META_CAPI_TOKEN in .env, or the Meta Pixel ID in the dashboard, is empty).');

            return self::SUCCESS;
        }
        $this->info('Sent '.$meta->sendPending((int) $this->option('limit')).' booking(s) to Meta.');

        return self::SUCCESS;
    }
}
