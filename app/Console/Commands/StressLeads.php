<?php

namespace App\Console\Commands;

use App\Models\Lead;
use App\Services\LeadService;
use App\Support\LeadOptions;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Load test: pushes N bookings through the real LeadService (validation already passed, dedupe, round-robin, insert).
 * Every row is tagged company "LOADTEST" so it can be removed with --cleanup. Never run on production data.
 */
class StressLeads extends Command
{
    protected $signature = 'leads:stress {count=1000} {--cleanup : delete LOADTEST rows instead} {--force : allow in production}';

    protected $description = 'Insert N fake bookings through LeadService and report throughput';

    public function handle(LeadService $service): int
    {
        if (app()->isProduction() && ! $this->option('force')) {
            $this->error('Refusing to run in production without --force.');

            return self::FAILURE;
        }

        if ($this->option('cleanup')) {
            $n = 0;
            do {
                $ids = Lead::where('company', 'LOADTEST')->limit(5000)->pluck('id');
                $n += Lead::whereIn('id', $ids)->delete();
            } while ($ids->isNotEmpty());
            $this->info("Deleted {$n} LOADTEST rows.");

            return self::SUCCESS;
        }

        $count = (int) $this->argument('count');
        $cities = array_keys(LeadOptions::CITIES);
        $acts = array_keys(LeadOptions::ACTIVITIES);
        $sources = LeadOptions::SOURCES;
        $start = microtime(true);
        $lap = $start;
        $new = 0;
        $replayed = 0;
        $base = random_int(10_000_000, 49_999_999);

        for ($i = 1; $i <= $count; $i++) {
            // ~2% repeat an earlier phone (exercises the 24h duplicate flag), the rest are unique numbers.
            $n = ($i > 100 && $i % 50 === 0) ? $base + $i - 77 : $base + $i;
            $res = $service->store([
                'clientId' => (string) Str::uuid(),
                'name' => 'Load '.$i,
                'company' => 'LOADTEST',
                'email' => "load{$i}@example.com",
                'phone' => '+9665'.str_pad((string) ($n % 100_000_000), 8, '0', STR_PAD_LEFT),
                'hasCo' => $i % 3 ? 'no' : 'yes',
                'sub' => $i % 7 ? 'no' : 'yes',
                'city' => $cities[$i % count($cities)],
                'act' => $acts[$i % count($acts)],
                'lang' => $i % 4 ? 'ar' : 'en',
                'source' => $sources[$i % count($sources)],
                'utm_campaign' => 'loadtest',
                'device' => $i % 5 ? 'mobile' : 'desktop',
            ], '127.0.0.1');
            $res['replayed'] ? $replayed++ : $new++;

            if ($i % 50_000 === 0 || $i === $count) {
                $now = microtime(true);
                $this->line(sprintf('%9d done  %7.0f/s (last block)  %7.0f/s (avg)  mem %4.0f MB',
                    $i, ($i % 50_000 ?: 50_000) / max($now - $lap, 1e-6), $i / ($now - $start), memory_get_usage(true) / 1048576));
                $lap = $now;
            }
        }

        $secs = microtime(true) - $start;
        $this->info(sprintf('DONE: %d new rows, %d replays, %.1fs, %.0f leads/s', $new, $replayed, $secs, $count / $secs));

        return self::SUCCESS;
    }
}
